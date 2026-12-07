@php
    $helplineConfig = helpline_settings();
    $helplineIsActive = (bool) ($helplineConfig['is_active'] ?? true);
    $helplineTz = $helplineConfig['timezone'] ?? 'Asia/Kolkata';
    $helplineTzLabel = $helplineConfig['timezone_label'] ?? 'IST';
    $helplineSchedule = $helplineConfig['schedule'] ?? [];
    $helplinePhone = $helplineConfig['phone'] ?? '+91 9824734531';
    $helplinePhoneHref = $helplineConfig['phone_href'] ?? 'tel:+919824734531';
    $helplinePhoneHrefAttr = str_starts_with((string) $helplinePhoneHref, 'tel:') ? $helplinePhoneHref : 'tel:' . $helplinePhoneHref;
    $helplineWhatsapp = $helplineConfig['whatsapp'] ?? '919824734531';
    $helplineWhatsappDisplay = $helplineConfig['whatsapp_display'] ?? $helplinePhone;
    $helplineEmail = $helplineConfig['email'] ?? 'info@fableadtechnolabs.com';
    $helplineCompany = $helplineConfig['company_name'] ?? 'Fablead Developers Technolab';

    $nowIst = \Carbon\Carbon::now($helplineTz);
    $dayOfWeek = $nowIst->dayOfWeek; // 0 = Sun, 1 = Mon ... 6 = Sat
    $currentMinutes = ($nowIst->hour * 60) + $nowIst->minute;

    $todayKey = $dayOfWeek === 0 ? 'sunday' : ($dayOfWeek === 6 ? 'saturday' : 'mon_fri');
    $todaySchedule = $helplineSchedule[$todayKey] ?? [];
    $isHelplineOpen = false;
    $helplineHint = '';

    $findNextOpenText = function (int $fromDay) use ($helplineSchedule): string {
        $dayNames = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];
        for ($offset = 1; $offset <= 7; $offset++) {
            $nextDay = ($fromDay + $offset) % 7;
            $key = $nextDay === 0 ? 'sunday' : ($nextDay === 6 ? 'saturday' : 'mon_fri');
            $sched = $helplineSchedule[$key] ?? [];
            if (empty($sched['is_closed']) && !empty($sched['start_text'])) {
                $dayLabel = $offset === 1 ? 'tomorrow' : ($dayNames[$nextDay] ?? 'next working day');
                return $dayLabel . ' at ' . $sched['start_text'];
            }
        }
        return '';
    };

    if (!empty($todaySchedule['is_closed'])) {
        $nextOpen = $findNextOpenText($dayOfWeek);
        $todayName = $dayOfWeek === 0 ? 'Sunday' : ($dayOfWeek === 6 ? 'Saturday' : 'today');
        $helplineHint = 'Closed on ' . $todayName . '.' . ($nextOpen !== '' ? ' Support opens ' . $nextOpen . ' ' . $helplineTzLabel . '.' : '');
    } elseif (isset($todaySchedule['start_minutes'], $todaySchedule['end_minutes']) && $todaySchedule['start_minutes'] !== null && $todaySchedule['end_minutes'] !== null) {
        $startMin = (int) $todaySchedule['start_minutes'];
        $endMin = (int) $todaySchedule['end_minutes'];
        $startText = $todaySchedule['start_text'] ?? '';
        $endText = $todaySchedule['end_text'] ?? '';

        $isHelplineOpen = $currentMinutes >= $startMin && $currentMinutes < $endMin;
        if ($isHelplineOpen) {
            $helplineHint = ($dayOfWeek === 6 ? 'Saturday support is active until ' : 'Our support desk is active right now until ') . $endText . ' ' . $helplineTzLabel . '.';
        } elseif ($currentMinutes < $startMin) {
            $helplineHint = 'Support opens today at ' . $startText . ' ' . $helplineTzLabel . '.';
        } else {
            $nextOpen = $findNextOpenText($dayOfWeek);
            $helplineHint = $nextOpen !== '' ? 'Support opens ' . $nextOpen . ' ' . $helplineTzLabel . '.' : 'Support is currently closed.';
        }
    } else {
        $isHelplineOpen = $helplineIsActive;
        $helplineHint = 'Support hours: ' . ($todaySchedule['time_text'] ?? 'Available') . '.';
    }
@endphp
@if($helplineIsActive)

<style>
    /* Helpline Modal Styles */
    .helpline-modal .modal-dialog {
        max-width: 400px;
    }

    .helpline-modal .modal-content {
        border: 0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 18px 44px rgba(15, 23, 42, 0.22);
        background-color: #ffffff;
    }

    .helpline-modal-header {
        background: linear-gradient(135deg, #1b2850 0%, #273b73 100%);
        padding: 13px 16px;
        color: #ffffff;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .helpline-header-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .helpline-headset-badge {
        width: 38px;
        height: 38px;
        min-width: 38px;
        border-radius: 10px;
        background: linear-gradient(135deg, #ff9f43 0%, #f97316 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        box-shadow: 0 6px 14px rgba(255, 159, 67, 0.35);
    }

    .helpline-header-text h5 {
        margin: 0 0 1px;
        font-size: 15px;
        font-weight: 700;
        color: #ffffff;
        line-height: 1.25;
    }

    .helpline-header-text p {
        margin: 0;
        font-size: 11px;
        color: rgba(255, 255, 255, 0.78);
        line-height: 1.3;
    }

    .helpline-modal-close {
        width: 28px;
        height: 28px;
        min-width: 28px;
        border-radius: 50%;
        border: none;
        background: rgba(255, 255, 255, 0.16);
        color: #ffffff;
        font-size: 16px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background-color 0.2s ease, transform 0.2s ease;
    }

    .helpline-modal-close:hover {
        background: rgba(255, 255, 255, 0.28);
        transform: scale(1.06);
    }

    .helpline-modal-body {
        padding: 14px 16px 16px;
    }

    .helpline-live-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 11px;
        border-radius: 10px;
        margin-bottom: 12px;
        border: 1px solid transparent;
    }

    .helpline-live-banner.is-open {
        background-color: #f0fdf4;
        border-color: #bbf7d0;
    }

    .helpline-live-banner.is-closed {
        background-color: #fff7ed;
        border-color: #fed7aa;
    }

    .helpline-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 999px;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .helpline-status-pill.is-open {
        background-color: #dcfce7;
        color: #15803d;
    }

    .helpline-status-pill.is-closed {
        background-color: #ffedd5;
        color: #c2410c;
    }

    .helpline-pulse-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
    }

    .helpline-pulse-dot.is-open {
        background-color: #16a34a;
        box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.6);
        animation: helplinePulse 1.8s infinite;
    }

    .helpline-pulse-dot.is-closed {
        background-color: #ea580c;
    }

    @keyframes helplinePulse {
        0% {
            box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.55);
        }
        70% {
            box-shadow: 0 0 0 7px rgba(22, 163, 74, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(22, 163, 74, 0);
        }
    }

    .helpline-live-hint {
        font-size: 11.5px;
        color: #475569;
        font-weight: 500;
        line-height: 1.35;
        margin: 0;
    }

    .helpline-section-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.45px;
        color: #64748b;
        margin-bottom: 7px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .helpline-current-time-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: none;
        letter-spacing: 0;
        font-variant-numeric: tabular-nums;
        padding: 2px 8px;
        border-radius: 999px;
        background-color: #f1f5f9;
        border: 1px solid #e2e8f0;
        color: #1b2850;
        white-space: nowrap;
    }

    .helpline-current-time-badge i {
        color: #ff9f43;
        font-size: 10px;
    }

    .helpline-hours-card {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 3px 11px;
        margin-bottom: 12px;
    }

    .helpline-hours-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 2px;
        border-bottom: 1px dashed #e2e8f0;
        font-size: 12.5px;
    }

    .helpline-hours-row:last-child {
        border-bottom: 0;
    }

    .helpline-hours-day {
        display: flex;
        align-items: center;
        gap: 7px;
        font-weight: 600;
        color: #1e293b;
    }

    .helpline-hours-day i {
        color: #ff9f43;
        width: 14px;
        text-align: center;
        font-size: 12px;
    }

    .helpline-today-tag {
        font-size: 9.5px;
        font-weight: 700;
        padding: 1.5px 6px;
        border-radius: 999px;
        background-color: rgba(255, 159, 67, 0.16);
        color: #d97706;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .helpline-hours-time {
        font-weight: 700;
        color: #1b2850;
        white-space: nowrap;
    }

    .helpline-hours-row.is-sunday .helpline-hours-time {
        color: #dc2626;
    }

    .helpline-contact-list {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .helpline-contact-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 11px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background-color: #ffffff;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.15s ease;
    }

    .helpline-contact-item:hover {
        border-color: #ff9f43;
        box-shadow: 0 6px 16px rgba(27, 40, 80, 0.07);
        transform: translateY(-1px);
    }

    .helpline-contact-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .helpline-contact-icon {
        width: 32px;
        height: 32px;
        min-width: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    .helpline-contact-icon.phone {
        background-color: #fff3e6;
        color: #f97316;
    }

    .helpline-contact-icon.whatsapp {
        background-color: #e8f8ee;
        color: #16a34a;
    }

    .helpline-contact-icon.email {
        background-color: #eef2ff;
        color: #4f46e5;
    }

    .helpline-contact-meta {
        min-width: 0;
    }

    .helpline-contact-label {
        display: block;
        font-size: 10.5px;
        font-weight: 600;
        color: #64748b;
        line-height: 1.2;
    }

    .helpline-contact-value {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: #1b2850;
        text-decoration: none;
        word-break: break-word;
    }

    .helpline-contact-actions {
        display: flex;
        align-items: center;
        gap: 5px;
        flex-shrink: 0;
    }

    .helpline-action-btn {
        font-size: 11.5px;
        font-weight: 600;
        padding: 4px 9px;
        border-radius: 7px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        color: #1b2850;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .helpline-action-btn:hover {
        background-color: #1b2850;
        border-color: #1b2850;
        color: #ffffff;
    }

    .helpline-action-btn.primary {
        background-color: #ff9f43;
        border-color: #ff9f43;
        color: #ffffff;
    }

    .helpline-action-btn.primary:hover {
        background-color: #f08e32;
        border-color: #f08e32;
        color: #ffffff;
    }

    .helpline-action-btn.whatsapp {
        background-color: #16a34a;
        border-color: #16a34a;
        color: #ffffff;
    }

    .helpline-action-btn.whatsapp:hover {
        background-color: #15803d;
        border-color: #15803d;
        color: #ffffff;
    }

    /* Dark Mode Overrides */
    :root[data-theme="dark"] .helpline-modal .modal-content {
        background-color: #1e293b !important;
        border: 1px solid #334155 !important;
    }

    :root[data-theme="dark"] .helpline-live-banner.is-open {
        background-color: rgba(22, 163, 74, 0.14);
        border-color: rgba(34, 197, 94, 0.35);
    }

    :root[data-theme="dark"] .helpline-live-banner.is-closed {
        background-color: rgba(249, 115, 22, 0.14);
        border-color: rgba(251, 146, 60, 0.35);
    }

    :root[data-theme="dark"] .helpline-live-hint,
    :root[data-theme="dark"] .helpline-section-title,
    :root[data-theme="dark"] .helpline-contact-label {
        color: #94a3b8;
    }

    :root[data-theme="dark"] .helpline-current-time-badge {
        background-color: #0f172a;
        border-color: #334155;
        color: #f1f5f9;
    }

    :root[data-theme="dark"] .helpline-hours-card,
    :root[data-theme="dark"] .helpline-contact-item {
        background-color: #0f172a;
        border-color: #334155;
    }

    :root[data-theme="dark"] .helpline-hours-row {
        border-bottom-color: #1e293b;
    }

    :root[data-theme="dark"] .helpline-hours-day,
    :root[data-theme="dark"] .helpline-hours-time,
    :root[data-theme="dark"] .helpline-contact-value {
        color: #f1f5f9;
    }

    :root[data-theme="dark"] .helpline-hours-row.is-sunday .helpline-hours-time {
        color: #f87171;
    }

    :root[data-theme="dark"] .helpline-action-btn {
        background-color: #1e293b;
        border-color: #334155;
        color: #e2e8f0;
    }

    :root[data-theme="dark"] .helpline-action-btn:hover {
        background-color: #334155;
        color: #ffffff;
    }

    @media (max-width: 575px) {
        .helpline-modal .modal-dialog {
            margin: 0.75rem auto;
            max-width: calc(100vw - 1.5rem);
        }

        .helpline-modal-header {
            padding: 16px;
        }

        .helpline-modal-body {
            padding: 16px;
        }

        .helpline-live-banner {
            flex-direction: column;
            align-items: flex-start;
        }

        .helpline-contact-item {
            flex-direction: column;
            align-items: flex-start;
        }

        .helpline-contact-actions {
            width: 100%;
            justify-content: flex-end;
        }
    }
</style>

<div class="modal fade helpline-modal" id="helplineSupportModal" tabindex="-1" aria-labelledby="helplineSupportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="helpline-modal-header">
                <div class="helpline-header-brand">
                    <div class="helpline-headset-badge">
                        <i class="fas fa-headset"></i>
                    </div>
                    <div class="helpline-header-text">
                        <h5 id="helplineSupportModalLabel">Customer Helpline &amp; Support</h5>
                        <p>{{ $helplineCompany }}</p>
                    </div>
                </div>
                <button type="button" class="helpline-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    &times;
                </button>
            </div>

            <div class="helpline-modal-body">
                {{-- Live Status Banner --}}
                <div id="helplineLiveBanner" class="helpline-live-banner {{ $isHelplineOpen ? 'is-open' : 'is-closed' }}">
                    <p id="helplineLiveHint" class="helpline-live-hint">{{ $helplineHint }}</p>
                    <span id="helplineModalStatusPill" class="helpline-status-pill {{ $isHelplineOpen ? 'is-open' : 'is-closed' }}">
                        <span id="helplineModalStatusDot" class="helpline-pulse-dot {{ $isHelplineOpen ? 'is-open' : 'is-closed' }}"></span>
                        <span id="helplineModalStatusText">{{ $isHelplineOpen ? 'Online Now' : 'Offline' }}</span>
                    </span>
                </div>

                {{-- Support Timings --}}
                <div class="helpline-section-title">
                    <span><i class="far fa-clock me-1"></i> Support Timings</span>
                    <span id="helplineCurrentTimeBadge" class="helpline-current-time-badge" title="Current Time ({{ $helplineTzLabel }})">
                        <i class="far fa-clock"></i>
                        <span id="helplineCurrentTimeText">{{ $nowIst->format('g:i:s A') }} {{ $helplineTzLabel }}</span>
                    </span>
                </div>
                <div class="helpline-hours-card">
                    <div class="helpline-hours-row" data-helpline-day="mon_fri">
                        <div class="helpline-hours-day">
                            <i class="fas fa-briefcase"></i>
                            <span>{{ $helplineSchedule['mon_fri']['label'] ?? 'Monday – Friday' }}</span>
                            <span class="helpline-today-tag {{ $todayKey === 'mon_fri' ? '' : 'd-none' }}">Today</span>
                        </div>
                        <span class="helpline-hours-time">{{ $helplineSchedule['mon_fri']['time_text'] ?? '10:00 AM – 6:00 PM' }}</span>
                    </div>

                    <div class="helpline-hours-row" data-helpline-day="saturday">
                        <div class="helpline-hours-day">
                            <i class="fas fa-calendar-day"></i>
                            <span>{{ $helplineSchedule['saturday']['label'] ?? 'Saturday' }}</span>
                            <span class="helpline-today-tag {{ $todayKey === 'saturday' ? '' : 'd-none' }}">Today</span>
                        </div>
                        <span class="helpline-hours-time">{{ $helplineSchedule['saturday']['time_text'] ?? '10:00 AM – 1:00 PM' }}</span>
                    </div>

                    <div class="helpline-hours-row is-sunday" data-helpline-day="sunday">
                        <div class="helpline-hours-day">
                            <i class="fas fa-calendar-times"></i>
                            <span>{{ $helplineSchedule['sunday']['label'] ?? 'Sunday' }}</span>
                            <span class="helpline-today-tag {{ $todayKey === 'sunday' ? '' : 'd-none' }}">Today</span>
                        </div>
                        <span class="helpline-hours-time">{{ $helplineSchedule['sunday']['time_text'] ?? 'Closed' }}</span>
                    </div>
                </div>

                {{-- Contact Channels --}}
                <div class="helpline-section-title">
                    <span><i class="fas fa-phone-volume me-1"></i> Reach Us</span>
                </div>
                <div class="helpline-contact-list">
                    <div class="helpline-contact-item">
                        <div class="helpline-contact-left">
                            <div class="helpline-contact-icon phone">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                            <div class="helpline-contact-meta">
                                <span class="helpline-contact-label">Helpline Number</span>
                                <a href="{{ $helplinePhoneHrefAttr }}" class="helpline-contact-value">{{ $helplinePhone }}</a>
                            </div>
                        </div>
                        <div class="helpline-contact-actions">
                            <button type="button" class="helpline-action-btn" id="copyHelplinePhoneBtn" data-copy-phone="{{ $helplinePhone }}">
                                <i class="far fa-copy"></i> <span>Copy</span>
                            </button>
                            <a href="{{ $helplinePhoneHrefAttr }}" class="helpline-action-btn primary">
                                <i class="fas fa-phone"></i> Call
                            </a>
                        </div>
                    </div>

                    <div class="helpline-contact-item">
                        <div class="helpline-contact-left">
                            <div class="helpline-contact-icon whatsapp">
                                <i class="fab fa-whatsapp"></i>
                            </div>
                            <div class="helpline-contact-meta">
                                <span class="helpline-contact-label">WhatsApp Support</span>
                                <span class="helpline-contact-value">{{ $helplineWhatsappDisplay }}</span>
                            </div>
                        </div>
                        <div class="helpline-contact-actions">
                            <a href="https://wa.me/{{ $helplineWhatsapp }}?text={{ urlencode('Hello, I need assistance with the ERP system.') }}" target="_blank" rel="noopener noreferrer" class="helpline-action-btn whatsapp">
                                <i class="fab fa-whatsapp"></i> Chat
                            </a>
                        </div>
                    </div>

                    <div class="helpline-contact-item">
                        <div class="helpline-contact-left">
                            <div class="helpline-contact-icon email">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="helpline-contact-meta">
                                <span class="helpline-contact-label">Email Support</span>
                                <a href="mailto:{{ $helplineEmail }}" class="helpline-contact-value">{{ $helplineEmail }}</a>
                            </div>
                        </div>
                        <div class="helpline-contact-actions">
                            <a href="mailto:{{ $helplineEmail }}?subject={{ rawurlencode('ERP Helpline Support Request') }}" class="helpline-action-btn">
                                <i class="far fa-paper-plane"></i> Mail
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        function getIstParts() {
            try {
                var now = new Date();
                var formatter = new Intl.DateTimeFormat('en-US', {
                    timeZone: @json($helplineTz),
                    weekday: 'short',
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                });
                var parts = formatter.formatToParts(now);
                var map = {};
                parts.forEach(function (p) { map[p.type] = p.value; });
                var dayMap = { Sun: 0, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 };
                var hour = parseInt(map.hour, 10);
                if (hour === 24) hour = 0;
                var minute = parseInt(map.minute, 10);
                return {
                    day: dayMap[map.weekday] !== undefined ? dayMap[map.weekday] : now.getDay(),
                    minutes: (hour * 60) + minute
                };
            } catch (e) {
                var local = new Date();
                return {
                    day: local.getDay(),
                    minutes: (local.getHours() * 60) + local.getMinutes()
                };
            }
        }

        function updateLiveClock() {
            var timeEl = document.getElementById('helplineCurrentTimeText');
            if (!timeEl) return;
            var tzLabel = @json($helplineTzLabel);
            try {
                var formatted = new Intl.DateTimeFormat('en-US', {
                    timeZone: @json($helplineTz),
                    hour: 'numeric',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: true
                }).format(new Date()).toUpperCase();
                timeEl.textContent = formatted + ' ' + tzLabel;
            } catch (e) {
                var now = new Date();
                timeEl.textContent = now.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: true }).toUpperCase() + ' ' + tzLabel;
            }
        }

        var helplineScheduleData = @json($helplineSchedule);

        function findNextOpenLabel(fromDay) {
            var dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            for (var offset = 1; offset <= 7; offset++) {
                var nextDay = (fromDay + offset) % 7;
                var key = nextDay === 0 ? 'sunday' : (nextDay === 6 ? 'saturday' : 'mon_fri');
                var sched = helplineScheduleData[key] || {};
                if (!sched.is_closed && sched.start_text) {
                    var dayLabel = offset === 1 ? 'tomorrow' : dayNames[nextDay];
                    return dayLabel + ' at ' + sched.start_text;
                }
            }
            return '';
        }

        function refreshHelplineStatus() {
            var ist = getIstParts();
            var d = ist.day;
            var m = ist.minutes;
            var tzLabel = @json($helplineTzLabel);
            var isOpen = false;
            var hint = '';
            var todayKey = d === 0 ? 'sunday' : (d === 6 ? 'saturday' : 'mon_fri');
            var todaySched = helplineScheduleData[todayKey] || {};

            if (todaySched.is_closed) {
                var dayName = d === 0 ? 'Sunday' : (d === 6 ? 'Saturday' : 'today');
                var nextClosedOpen = findNextOpenLabel(d);
                hint = 'Closed on ' + dayName + '.' + (nextClosedOpen ? ' Support opens ' + nextClosedOpen + ' ' + tzLabel + '.' : '');
            } else if (typeof todaySched.start_minutes === 'number' && typeof todaySched.end_minutes === 'number') {
                var startMin = todaySched.start_minutes;
                var endMin = todaySched.end_minutes;
                isOpen = m >= startMin && m < endMin;
                if (isOpen) {
                    hint = (d === 6 ? 'Saturday support is active until ' : 'Our support desk is active right now until ') + (todaySched.end_text || '') + ' ' + tzLabel + '.';
                } else if (m < startMin) {
                    hint = 'Support opens today at ' + (todaySched.start_text || '') + ' ' + tzLabel + '.';
                } else {
                    var nextOpen = findNextOpenLabel(d);
                    hint = nextOpen ? ('Support opens ' + nextOpen + ' ' + tzLabel + '.') : 'Support is currently closed.';
                }
            } else {
                isOpen = true;
                hint = 'Support hours: ' + (todaySched.time_text || 'Available') + '.';
            }

            var banner = document.getElementById('helplineLiveBanner');
            var pill = document.getElementById('helplineModalStatusPill');
            var dot = document.getElementById('helplineModalStatusDot');
            var statusText = document.getElementById('helplineModalStatusText');
            var hintEl = document.getElementById('helplineLiveHint');

            if (banner) {
                banner.classList.toggle('is-open', isOpen);
                banner.classList.toggle('is-closed', !isOpen);
            }
            if (pill) {
                pill.classList.toggle('is-open', isOpen);
                pill.classList.toggle('is-closed', !isOpen);
            }
            if (dot) {
                dot.classList.toggle('is-open', isOpen);
                dot.classList.toggle('is-closed', !isOpen);
            }
            if (statusText) {
                statusText.textContent = isOpen ? 'Online Now' : 'Offline';
            }
            if (hintEl) {
                hintEl.textContent = hint;
            }

            document.querySelectorAll('[data-helpline-day]').forEach(function (row) {
                var tag = row.querySelector('.helpline-today-tag');
                if (tag) {
                    tag.classList.toggle('d-none', row.getAttribute('data-helpline-day') !== todayKey);
                }
            });

            document.querySelectorAll('.helpline-status-dot-indicator').forEach(function (el) {
                el.classList.toggle('is-open', isOpen);
                el.classList.toggle('is-closed', !isOpen);
            });

            document.querySelectorAll('.helpline-status-badge-text').forEach(function (el) {
                el.textContent = isOpen ? 'Online' : 'Closed';
                el.classList.toggle('is-open', isOpen);
                el.classList.toggle('is-closed', !isOpen);
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            var modalEl = document.getElementById('helplineSupportModal');
            if (modalEl && modalEl.parentElement !== document.body) {
                document.body.appendChild(modalEl);
            }

            updateLiveClock();
            refreshHelplineStatus();
            setInterval(function () {
                updateLiveClock();
                refreshHelplineStatus();
            }, 1000);

            if (modalEl) {
                modalEl.addEventListener('show.bs.modal', function () {
                    updateLiveClock();
                    refreshHelplineStatus();
                });
            }

            var copyBtn = document.getElementById('copyHelplinePhoneBtn');
            if (copyBtn) {
                copyBtn.addEventListener('click', function () {
                    var phone = copyBtn.getAttribute('data-copy-phone') || '';
                    if (!phone) return;
                    var onCopied = function () {
                        var origHtml = copyBtn.innerHTML;
                        copyBtn.innerHTML = '<i class="fas fa-check text-success"></i> <span>Copied</span>';
                        setTimeout(function () {
                            copyBtn.innerHTML = origHtml;
                        }, 1800);
                    };

                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(phone).then(onCopied).catch(function () {});
                    } else {
                        var temp = document.createElement('input');
                        temp.value = phone;
                        document.body.appendChild(temp);
                        temp.select();
                        try {
                            document.execCommand('copy');
                            onCopied();
                        } catch (e) {}
                        document.body.removeChild(temp);
                    }
                });
            }
        });
    })();
</script>
@endif
