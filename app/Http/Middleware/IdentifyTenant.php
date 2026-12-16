<?php

namespace App\Http\Middleware;

use App\Exceptions\TenantResolutionException;
use App\Services\Tenancy\TenantManager;
use App\Support\AppViewData;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Must run before anything that touches the database, session or storage.
 */
class IdentifyTenant
{
    public function __construct(private readonly TenantManager $tenancy) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->tenancy->enabled()) {
            return $next($request);
        }

        // Activation must be reachable before login or tenant resolution.
        // Otherwise / redirects to /license and tenancy redirects it back to /.
        if ($request->is('license', 'license/*', 'plans/razorpay/create-order', 'plans/razorpay/verify', 'plan-renewal/*')) {
            return $next($request);
        }

        // Resolve tenant via explicit License Key header or query/body param (e.g. Flutter Desktop app sync)
        $licenseKey = $request->header('X-License-Key')
            ?? $request->header('X-Tenant-Key')
            ?? $request->header('X-Purchase-Code')
            ?? $request->input('license_key')
            ?? $request->input('tenant_license')
            ?? $request->input('unique_id')
            ?? $request->input('purchase_code');

        if (! empty($licenseKey) && is_string($licenseKey) && trim($licenseKey) !== '') {
            try {
                $fresh = $request->boolean('fresh_license') || $request->has('refresh_tenant');
                $tenant = $this->tenancy->resolveByLicenseKey(trim($licenseKey), $fresh);
                // Explicit license must win — do not re-stick an older session DB
                // (Flutter sync / multi-client Desktop can switch licenses on same host).
                if ($request->hasSession()) {
                    $lk = strtoupper(trim((string) ($tenant['unique_id'] ?? $tenant['license_key'] ?? $licenseKey)));
                    $resolvedDb = (string) ($tenant['db']['resolved_database'] ?? $tenant['db']['database'] ?? '');
                    $request->session()->put('tenant_id', (int) ($tenant['id'] ?? 0));
                    $request->session()->put('tenant', $tenant);
                    $request->session()->put('client_license_key', $lk);
                    $request->session()->put('tenant_unique_id_synced', true);
                    if ($resolvedDb !== '' && ! empty($tenant['id'])) {
                        $request->session()->put('tenant_resolved_for', (int) $tenant['id']);
                        $request->session()->put('tenant_resolved_database', $resolvedDb);
                    }
                }
                $request->attributes->set('tenant', $tenant);
                AppViewData::share();
                return $next($request);
            } catch (TenantResolutionException $e) {
                return $this->deny($request, $e);
            }
        }

        // Browser POS sends X-Tenant-Id so we can detect session/tenant mismatch early
        $headerTenantId = (int) ($request->header('X-Tenant-Id') ?: 0);
        if ($headerTenantId > 0 && $request->hasSession() && $request->session()->has('tenant_id')) {
            $sessionTenantId = (int) $request->session()->get('tenant_id');
            if ($sessionTenantId > 0 && $sessionTenantId !== $headerTenantId) {
                return response()->json([
                    'status' => false,
                    'message' => 'Hotel session mismatch. Please refresh the page and login again.',
                    'tenant_error' => 'TENANT_MISMATCH',
                    'session_tenant_id' => $sessionTenantId,
                    'request_tenant_id' => $headerTenantId,
                ], 409);
            }
        }

        // If a tenant session already exists, resolve and activate that tenant
        if ($request->hasSession() && $request->session()->has('tenant_id')) {
            try {
                $tenantId = (int) $request->session()->get('tenant_id');
                $sessionTenant = $request->session()->get('tenant');
                $missingLicense = ! is_array($sessionTenant)
                    || (empty($sessionTenant['unique_id']) && empty($sessionTenant['license_key']));
                $lastLookup = (int) $request->session()->get('tenant_license_lookup_at', 0);
                // Re-fetch when missing license (throttle 60s) or explicit refresh
                $forceFresh = $request->has('refresh_tenant')
                    || $request->has('refresh_permissions')
                    || ($missingLicense && (time() - $lastLookup) >= 60);

                $tenant = $this->tenancy->resolveById($tenantId, $forceFresh);
                $tenant = $this->stickSessionDatabase($request, $tenant);

                // Keep license key if a fresh admin payload still omits unique_id
                $sessionLicense = null;
                if (is_array($sessionTenant)) {
                    $sessionLicense = $sessionTenant['unique_id']
                        ?? $sessionTenant['license_key']
                        ?? null;
                }
                $sessionLicense = $sessionLicense
                    ?: $request->session()->get('client_license_key');
                if (empty($tenant['unique_id']) && empty($tenant['license_key']) && ! empty($sessionLicense)) {
                    $tenant['unique_id'] = strtoupper(trim((string) $sessionLicense));
                    $tenant['license_key'] = $tenant['unique_id'];
                }

                // Still missing → fetch from admin setup/search (same License Key as admin Edit Setup)
                if (empty($tenant['unique_id']) && empty($tenant['license_key'])) {
                    try {
                        $tenant = $this->tenancy->ensureLicenseKey($tenant, [
                            'domain' => $tenant['domain'] ?? $request->getHost(),
                            'client_name' => $tenant['client_name'] ?? null,
                            'brand_name' => $tenant['brand_name'] ?? null,
                            'email' => $tenant['email'] ?? null,
                        ], $forceFresh || $missingLicense);
                    } catch (\Throwable) {
                        // continue without license
                    }
                }

                $request->session()->put('tenant', $tenant);
                if ($forceFresh) {
                    $request->session()->put('tenant_license_lookup_at', time());
                }
                if (! empty($tenant['unique_id']) || ! empty($tenant['license_key'])) {
                    $lk = strtoupper(trim((string) ($tenant['unique_id'] ?? $tenant['license_key'])));
                    $request->session()->put('tenant_unique_id_synced', true);
                    $request->session()->put('client_license_key', $lk);
                }

                AppViewData::share();
                return $next($request);
            } catch (TenantResolutionException $e) {
                // If remote admin_erp is temporarily unreachable, fallback to cached session tenant if valid
                $cachedTenant = $request->session()->get('tenant');
                if (is_array($cachedTenant) && !empty($cachedTenant['db']['database']) && $e->reason === 'UNREACHABLE') {
                    try {
                        $cachedTenant = $this->stickSessionDatabase($request, $cachedTenant);
                        $this->tenancy->activate($cachedTenant);
                        AppViewData::share();
                        return $next($request);
                    } catch (\Throwable) {
                        // proceed to deny
                    }
                }

                // If tenant is expired/inactive, logout and deny
                if ($request->hasSession()) {
                    $request->session()->forget(['tenant_id', 'tenant', 'tenant_resolved_database', 'tenant_unique_id_synced', 'tenant_resolved_for']);
                }
                \Illuminate\Support\Facades\Auth::guard('web')->logout();
                return $this->deny($request, $e);
            }
        }

        // If user is already authenticated via session cookie but tenant_id is missing from session,
        // recover tenant using authenticated user's email or cleanly log out to prevent redirect loops.
        if ($request->hasSession() && \Illuminate\Support\Facades\Auth::guard('web')->check()) {
            $user = \Illuminate\Support\Facades\Auth::guard('web')->user();
            if ($user && !empty($user->email)) {
                try {
                    $tenant = $this->tenancy->resolveByEmail($user->email);
                    $tenant = $this->stickSessionDatabase($request, $tenant);
                    $request->session()->put('tenant_id', $tenant['id']);
                    $request->session()->put('tenant', $tenant);

                    AppViewData::share();
                    return $next($request);
                } catch (\Throwable) {
                    \Illuminate\Support\Facades\Auth::guard('web')->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }
            } else {
                \Illuminate\Support\Facades\Auth::guard('web')->logout();
                $request->session()->invalidate();
            }
        }

        // If request is on central domain or localhost and not yet authenticated, handle public endpoints
        $centralHost = static::isCentralHost($request->getHost());

        // For public login, logout, face login, attendance, sync, and digital menu (QR) endpoints
        if ($request->is('/') || $request->is('login') || $request->is('logout') || $request->is('auth/*') || $request->is('face-login*') || $request->is('api/face-login-data') || $request->is('iclock/*') || $request->is('attendance/biometric*') || $request->is('face-photo/*') || $request->is('api/v1/sync*') || $request->is('api/sync*') || $request->is('m') || $request->is('m/*') || $request->is('terms-and-conditions') || $request->is('privacy-policy') || $request->is('refund-cancellation-policy')) {
            // Digital menu on central host: /m/{tenantId}/{token} — activate tenant DB for guests (no login)
            if ($request->is('m/*')) {
                $segments = $request->segments(); // [m, tenantId, token]
                $tenantFromUrl = isset($segments[1]) && ctype_digit((string) $segments[1]) ? (int) $segments[1] : null;
                if ($tenantFromUrl) {
                    try {
                        $this->tenancy->resolveById($tenantFromUrl);
                        AppViewData::share();
                    } catch (TenantResolutionException $e) {
                        return $this->deny($request, $e);
                    }

                    return $next($request);
                }
            }

            if (! $centralHost) {
                // If on a client subdomain, resolve that client's branding/theme
                try {
                    $this->tenancy->resolveByHost($request->getHost());
                    AppViewData::share();
                } catch (TenantResolutionException $e) {
                    // Ignore on public signin
                }
            }
            return $next($request);
        }

        // On central domain without a tenant session, redirect unauthenticated users to login
        if ($centralHost) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['status' => false, 'error' => 'Unauthenticated'], 401);
            }
            if (! $request->is('/')) {
                return redirect()->route('auth.signin');
            }
            return $next($request);
        }

        // Otherwise attempt domain resolution (subdomain-based access)
        try {
            $this->tenancy->resolveByHost($request->getHost());
        } catch (TenantResolutionException $e) {
            return $this->deny($request, $e);
        }

        AppViewData::share();

        return $next($request);
    }

    /**
     * Keep the same MySQL schema for the whole browser session.
     * Prevents product list / Place Order flipping between empty u123_* and populated local DBs.
     */
    private function stickSessionDatabase(Request $request, array $tenant): array
    {
        if (! $request->hasSession()) {
            return $tenant;
        }

        $tenantId = (int) ($tenant['id'] ?? 0);
        $resolved = (string) ($tenant['db']['resolved_database']
            ?? config('database.connections.' . config('database.default') . '.database')
            ?? ($tenant['db']['database'] ?? ''));

        $stickyTenantId = (int) $request->session()->get('tenant_resolved_for', 0);
        $stickyDb = (string) $request->session()->get('tenant_resolved_database', '');

        if ($tenantId > 0 && $stickyTenantId === $tenantId && $stickyDb !== '') {
            $current = (string) ($tenant['db']['resolved_database'] ?? $tenant['db']['database'] ?? '');
            if ($current !== $stickyDb) {
                $tenant['db']['resolved_database'] = $stickyDb;
                $tenant = $this->tenancy->activate($tenant);
            }

            return $tenant;
        }

        if ($tenantId > 0 && $resolved !== '') {
            $request->session()->put('tenant_resolved_for', $tenantId);
            $request->session()->put('tenant_resolved_database', $resolved);
        }

        return $tenant;
    }

    private function deny(Request $request, TenantResolutionException $e): Response
    {
        $status = in_array($e->status, [401, 403, 404, 409, 500, 503], true) ? $e->status : 403;

        if ($request->expectsJson() || $request->is('api/*')) {
            $planName = $e->context['plan_name'] ?? null;
            $endDate = $e->context['expiry_date'] ?? null;
            $renewalSchedule = $e->context['renewal_schedule'] ?? null;
            $renewalAmount = $e->context['renewal_amount'] ?? 0;
            $billingCycle = $e->context['billing_cycle'] ?? 'Monthly';

            try {
                $tenantData = function_exists('tenant') ? tenant() : null;
                if (is_array($tenantData)) {
                    $planName = $planName ?: ($tenantData['plan_name'] ?? null);
                    $endDate = $endDate ?: ($tenantData['expiry_date'] ?? null);
                    $billingCycle = $tenantData['billing_cycle'] ?? $billingCycle;
                    $renewalSchedule = $renewalSchedule ?: ($tenantData['renewal_schedule'] ?? null);
                    $renewalAmount = $renewalAmount ?: (float) ($tenantData['renewal_amount'] ?? $tenantData['renewal_price'] ?? 0);
                }

                $latestPlan = \App\Models\Plan::latest('id')->first();
                if ($latestPlan) {
                    $planName = $planName ?: ($latestPlan->name ?? 'Starter');
                    $endDate = $endDate ?: ($latestPlan->end_date ? \Carbon\Carbon::parse($latestPlan->end_date)->format('d-m-Y') : null);
                    $billingCycle = $latestPlan->duration ?? $billingCycle;
                    if (!$renewalSchedule) {
                        $renewalSchedule = app(\App\Services\BillingAnchorService::class)->calculateRenewalSchedule($latestPlan);
                    }
                    $scheduleAmount = (float) ($renewalSchedule['total_renewal_amount'] ?? $renewalSchedule['expected_base_amount'] ?? 0);
                    $renewalAmount = $scheduleAmount > 0
                        ? $scheduleAmount
                        : (float) (((float) ($latestPlan->renewal_price ?? 0)) > 0 ? $latestPlan->renewal_price : (((float) ($latestPlan->price ?? 0)) > 0 ? $latestPlan->price : $renewalAmount));
                }
            } catch (\Throwable) {
            }

            return response()->json([
                'status' => false,
                'success' => false,
                'is_expired' => ($e->reason === 'expired' || str_contains(strtolower($e->getMessage()), 'expired')),
                'tenant_error' => $e->reason,
                'error' => $e->getMessage(),
                'message' => $e->getMessage(),
                'plan_name' => $planName,
                'end_date' => $endDate,
                'expiry_date' => $endDate,
                'renewal_amount' => $renewalAmount,
                'billing_cycle' => $billingCycle,
                'renewal_schedule' => $renewalSchedule,
            ], $status);
        }

        return response()->view('errors.tenant', [
            'reason' => $e->reason,
            'message' => $e->getMessage(),
            'expiryDate' => $e->context['expiry_date'] ?? null,
        ], $status);
    }

    public static function isCentralHost(string $host): bool
    {
        $host = strtolower(trim($host));
        $host = preg_replace('#:\d+$#', '', $host);

        $appHost = parse_url(config('app.url'), PHP_URL_HOST);
        if ($appHost && strtolower($appHost) === $host) {
            return true;
        }

        return in_array($host, [
            'localhost',
            '127.0.0.1',
            'hotel-erp.fableadtech.com',
            'hotel.fableadtech.com',
            'devhotel.fableadtech.com',
            'erp.fableadtech.com',
            'deverp.fableadtech.com',
        ], true);
    }
}
