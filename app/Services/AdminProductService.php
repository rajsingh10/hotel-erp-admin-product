<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AdminProductService
{
    private ?array $helplineMemo = null;

    /**
     * Get Helpline & Support settings dynamically from admin_products (DB -> HTTP API -> Fallbacks).
     */
    public function getHelplineSettings(bool $fresh = false): array
    {
        if (! $fresh && $this->helplineMemo !== null) {
            return $this->helplineMemo;
        }

        $cacheKey = 'admin_products_helpline_settings';
        $backoffKey = 'admin_products_helpline_settings_backoff';

        if ($fresh) {
            $this->helplineMemo = null;
            try {
                Cache::forget($cacheKey);
                Cache::forget($backoffKey);
            } catch (\Throwable) {
                // Ignore cache errors
            }
        }

        $raw = [];
        $helplineKeys = [
            'helpline_number',
            'whatsapp_support',
            'support_email',
            'monday_friday_timing',
            'saturday_timing',
            'sunday_timing',
            'helpline_active',
            'helpline_whatsapp',
            'helpline_email',
            'mon_fri_timing',
        ];

        // Priority 1: Direct DB lookup on central admin_erp settings table
        try {
            if ($this->isAdminDbConnected()) {
                $dbSettings = DB::connection('admin_erp')
                    ->table('settings')
                    ->whereIn('key', array_merge($helplineKeys, ['company_name']))
                    ->pluck('value', 'key')
                    ->toArray();

                $hasHelplineKey = false;
                foreach ($helplineKeys as $k) {
                    if (array_key_exists($k, $dbSettings) && $dbSettings[$k] !== null && $dbSettings[$k] !== '') {
                        $hasHelplineKey = true;
                        break;
                    }
                }

                if ($hasHelplineKey) {
                    $raw = $dbSettings;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('AdminProductService helpline DB lookup failed: ' . $e->getMessage());
        }

        // Priority 2: HTTP API (GET {ADMIN_API_URL}/helpline) with 60s cache + 30s failure backoff
        if (empty($raw)) {
            $cached = null;
            $inBackoff = false;

            if (! $fresh) {
                try {
                    $cached = Cache::get($cacheKey);
                    $inBackoff = (bool) Cache::get($backoffKey, false);
                } catch (\Throwable) {
                    $cached = null;
                }
            }

            if (is_array($cached) && ! empty($cached)) {
                $raw = $cached;
            } elseif (! $inBackoff) {
                try {
                    $apiUrl = rtrim($this->getAdminApiUrl(), '/');
                    $response = Http::timeout(3)->acceptJson()->get($apiUrl . '/helpline');
                    if ($response->successful()) {
                        $json = $response->json();
                        $payload = is_array($json['data'] ?? null) ? $json['data'] : (is_array($json) ? $json : []);
                        if (! empty($payload)) {
                            $raw = $payload;
                            try {
                                Cache::put($cacheKey, $raw, 60);
                            } catch (\Throwable) {
                                // Ignore cache write failure
                            }
                        } else {
                            try {
                                Cache::put($backoffKey, true, 30);
                            } catch (\Throwable) {
                            }
                        }
                    } else {
                        try {
                            Cache::put($backoffKey, true, 30);
                        } catch (\Throwable) {
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('AdminProductService helpline HTTP lookup failed: ' . $e->getMessage());
                    try {
                        Cache::put($backoffKey, true, 30);
                    } catch (\Throwable) {
                    }
                }
            }
        }

        // Priority 3: Fallbacks -> tenant('helpline'), then config('helpline')
        if (empty($raw) && function_exists('tenant')) {
            try {
                $tenantHelpline = tenant('helpline');
                if (is_array($tenantHelpline) && ! empty($tenantHelpline)) {
                    $raw = $tenantHelpline;
                }
            } catch (\Throwable) {
            }
        }

        $normalized = $this->normalizeHelplineSettings(is_array($raw) ? $raw : []);
        $this->helplineMemo = $normalized;

        return $normalized;
    }

    /**
     * Get Central Admin Products API URL dynamically.
     */
    public function getAdminApiUrl(): string
    {
        $url = env('ADMIN_PRODUCTS_API_URL') ?: env('TENANT_API_URL') ?: config('tenant.api_url');
        if (! empty($url) && ! in_array(rtrim((string) $url, '/'), ['http://127.0.0.1:8000/api', 'http://localhost:8000/api'], true)) {
            $cleaned = rtrim((string) $url, '/');
            return preg_replace('#/tenant/?$#i', '', $cleaned);
        }

        $host = request()?->getHost();
        if ($host && ! in_array($host, ['localhost', '127.0.0.1', '::1'], true) && ! str_ends_with($host, '.test')) {
            return 'https://admin-products.fableadtech.com/services/public/api';
        }

        return ! empty($url) ? preg_replace('#/tenant/?$#i', '', rtrim((string) $url, '/')) : 'http://127.0.0.1:8000/api';
    }

    /**
     * Normalize and parse raw helpline settings into consistent display, link, and schedule structures.
     */
    private function normalizeHelplineSettings(array $raw): array
    {
        $fallback = (array) config('helpline', []);

        $activeRaw = $raw['helpline_active'] ?? ($raw['is_active'] ?? ($fallback['is_active'] ?? true));
        $isActive = true;
        if (is_bool($activeRaw)) {
            $isActive = $activeRaw;
        } else {
            $activeStr = strtolower(trim((string) $activeRaw));
            if (in_array($activeStr, ['0', 'false', 'inactive', 'off', 'no'], true)) {
                $isActive = false;
            }
        }

        $phone = trim((string) ($raw['helpline_number'] ?? ($raw['phone'] ?? ($fallback['phone'] ?? '+91 9824734531'))));
        if ($phone === '') {
            $phone = (string) ($fallback['phone'] ?? '+91 9824734531');
        }

        $cleanPhone = preg_replace('/[^\d+]/', '', $phone);
        if (str_starts_with($cleanPhone, '+')) {
            $cleanPhone = '+' . str_replace('+', '', substr($cleanPhone, 1));
        } else {
            $cleanPhone = str_replace('+', '', $cleanPhone);
        }
        $phoneHref = $cleanPhone !== '' ? 'tel:' . $cleanPhone : 'tel:+919824734531';

        $whatsappDisplay = trim((string) (
            $raw['whatsapp_support']
            ?? ($raw['helpline_whatsapp'] ?? ($raw['whatsapp_display'] ?? ($raw['whatsapp'] ?? ($fallback['whatsapp_support'] ?? $phone))))
        ));
        if ($whatsappDisplay === '') {
            $whatsappDisplay = $phone;
        }

        $whatsappDigits = preg_replace('/\D/', '', $whatsappDisplay);
        if (strlen($whatsappDigits) === 10) {
            $whatsappDigits = '91' . $whatsappDigits;
        }

        $email = trim((string) (
            $raw['support_email']
            ?? ($raw['helpline_email'] ?? ($raw['email'] ?? ($fallback['email'] ?? 'info@fableadtechnolabs.com')))
        ));
        if ($email === '') {
            $email = (string) ($fallback['email'] ?? 'info@fableadtechnolabs.com');
        }

        $companyName = trim((string) ($raw['company_name'] ?? ($fallback['company_name'] ?? 'Fablead Developers Technolab')));
        if ($companyName === '') {
            $companyName = 'Fablead Developers Technolab';
        }

        $monFriRaw = trim((string) (
            $raw['monday_friday_timing']
            ?? ($raw['mon_fri_timing'] ?? ($fallback['monday_friday_timing'] ?? '10:00 AM – 6:00 PM'))
        ));
        $satRaw = trim((string) ($raw['saturday_timing'] ?? ($fallback['saturday_timing'] ?? '10:00 AM – 1:00 PM')));
        $sunRaw = trim((string) ($raw['sunday_timing'] ?? ($fallback['sunday_timing'] ?? 'Closed')));

        $monFriSchedule = array_merge([
            'label' => 'Monday – Friday',
            'short_label' => 'Mon–Fri',
        ], $this->parseHelplineTiming($monFriRaw !== '' ? $monFriRaw : '10:00 AM – 6:00 PM'));

        $satSchedule = array_merge([
            'label' => 'Saturday',
            'short_label' => 'Sat',
        ], $this->parseHelplineTiming($satRaw !== '' ? $satRaw : '10:00 AM – 1:00 PM'));

        $sunSchedule = array_merge([
            'label' => 'Sunday',
            'short_label' => 'Sun',
        ], $this->parseHelplineTiming($sunRaw !== '' ? $sunRaw : 'Closed'));

        return [
            'is_active' => $isActive,
            'helpline_active' => $isActive ? '1' : '0',
            'timezone' => 'Asia/Kolkata',
            'timezone_label' => 'IST',
            'company_name' => $companyName,
            'phone' => $phone,
            'helpline_number' => $phone,
            'phone_href' => $phoneHref,
            'whatsapp_display' => $whatsappDisplay,
            'whatsapp_support' => $whatsappDisplay,
            'whatsapp' => $whatsappDigits,
            'email' => $email,
            'support_email' => $email,
            'monday_friday_timing' => $monFriSchedule['time_text'],
            'saturday_timing' => $satSchedule['time_text'],
            'sunday_timing' => $sunSchedule['time_text'],
            'mon_fri_short' => $monFriSchedule['short_time'],
            'saturday_short' => $satSchedule['short_time'],
            'sunday_short' => $sunSchedule['short_time'],
            'schedule' => [
                'mon_fri' => $monFriSchedule,
                'saturday' => $satSchedule,
                'sunday' => $sunSchedule,
            ],
        ];
    }

    /**
     * Parse a helpline timing string (e.g. "Closed", "10:00 AM – 6:00 PM", "9:30 AM - 7:00 PM", "10 AM to 5 PM").
     */
    private function parseHelplineTiming(string $timing): array
    {
        $clean = trim(preg_replace('/\s+/u', ' ', $timing));
        $lower = strtolower($clean);

        if ($clean === '' || in_array($lower, ['closed', 'close', 'off', 'holiday', 'unavailable', 'n/a'], true)) {
            return [
                'time_text' => 'Closed',
                'short_time' => 'Closed',
                'start_minutes' => null,
                'end_minutes' => null,
                'start_text' => null,
                'end_text' => null,
                'is_closed' => true,
            ];
        }

        $parts = preg_split('/\s*(?:–|—|-|\bto\b)\s*/iu', $clean, 2);
        if (is_array($parts) && count($parts) === 2) {
            $start = $this->parseTimeTokenToMinutes($parts[0]);
            $end = $this->parseTimeTokenToMinutes($parts[1]);

            if ($start !== null && $end !== null) {
                $startText = $this->formatMinutesLabel($start, false);
                $endText = $this->formatMinutesLabel($end, false);
                $startShort = $this->formatMinutesLabel($start, true);
                $endShort = $this->formatMinutesLabel($end, true);

                return [
                    'time_text' => $startText . ' – ' . $endText,
                    'short_time' => $startShort . ' – ' . $endShort,
                    'start_minutes' => $start,
                    'end_minutes' => $end,
                    'start_text' => $startText,
                    'end_text' => $endText,
                    'is_closed' => false,
                ];
            }
        }

        return [
            'time_text' => $clean,
            'short_time' => $clean,
            'start_minutes' => null,
            'end_minutes' => null,
            'start_text' => null,
            'end_text' => null,
            'is_closed' => false,
        ];
    }

    /**
     * Convert a time token like "10:00 AM", "9:30 am", "10 AM", or "18:00" into minutes since midnight.
     */
    private function parseTimeTokenToMinutes(string $token): ?int
    {
        $token = trim($token);
        if (! preg_match('/^(\d{1,2})(?::(\d{2}))?\s*(AM|PM)?$/i', $token, $m)) {
            return null;
        }

        $hour = (int) $m[1];
        $minute = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
        $meridiem = isset($m[3]) ? strtoupper($m[3]) : '';

        if ($minute < 0 || $minute > 59) {
            return null;
        }

        if ($meridiem !== '') {
            if ($hour < 1 || $hour > 12) {
                return null;
            }
            if ($meridiem === 'AM') {
                $hour = ($hour === 12) ? 0 : $hour;
            } else {
                $hour = ($hour === 12) ? 12 : ($hour + 12);
            }
        } elseif ($hour < 0 || $hour > 23) {
            return null;
        }

        return ($hour * 60) + $minute;
    }

    /**
     * Format minutes since midnight to "10:00 AM" (or "10 AM" when $short is true and minutes == 0).
     */
    private function formatMinutesLabel(int $minutes, bool $short = false): string
    {
        $hour24 = intdiv($minutes, 60) % 24;
        $min = $minutes % 60;
        $meridiem = $hour24 >= 12 ? 'PM' : 'AM';
        $hour12 = $hour24 % 12;
        if ($hour12 === 0) {
            $hour12 = 12;
        }

        if ($short && $min === 0) {
            return $hour12 . ' ' . $meridiem;
        }

        return sprintf('%d:%02d %s', $hour12, $min, $meridiem);
    }

    /**
     * Check whether direct admin_erp connection is configured and reachable.
     */
    private function isAdminDbConnected(): bool
    {
        if (! config('database.connections.admin_erp')) {
            return false;
        }

        try {
            DB::connection('admin_erp')->getPdo();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
