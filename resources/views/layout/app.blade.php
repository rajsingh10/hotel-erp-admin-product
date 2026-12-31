@php
    $settings = App\Models\Setting::first();
    $imagePath = rtrim(env('ImagePath') ?? '', '/');
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <!-- <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0"> -->
    
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Fablead Inventory-Billing Software">
    <meta name="keywords" content="inventory management, billing system, invoice generator, purchase orders, inventory control, POS system, admin dashboard">
    <meta name="author" content="Fablead Developers Technolab">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(session()->has('tenant_id'))
    <meta name="tenant-id" content="{{ (int) session('tenant_id') }}">
    <meta name="tenant-db" content="{{ session('tenant_resolved_database') ?: (session('tenant')['db']['resolved_database'] ?? session('tenant')['db']['database'] ?? '') }}">
    @endif
    
    <title>@yield('title', 'Default Title')</title>

    <!-- <link rel="shortcut icon" type="image/x-icon"
        href="{{ optional($settings)->favicon ? rtrim(image_path_base(), '/').'/storage/' . $settings->favicon : 'https://fableadtechnolabs.com/favicon-192x192.webp' }}"> -->
    <link rel="icon" type="image/webp" href="{{ env('ImagePath').'/admin/assets/img/favicon-192x192.webp?v=2' }}">
    <link rel="stylesheet" href="{{ rtrim(image_path_base(), '/').'/admin/assets/css/bootstrap.min.css' }}">
    <link rel="stylesheet" href="{{ rtrim(image_path_base(), '/').'/admin/assets/plugins/owlcarousel/owl.carousel.min.css' }}">
    <link rel="stylesheet" href="{{ rtrim(image_path_base(), '/').'/admin/assets/plugins/owlcarousel/owl.theme.default.min.css' }}">
    <link rel="stylesheet" href="{{ rtrim(image_path_base(), '/').'/admin/assets/css/animate.css' }}">
    <link rel="stylesheet" href="{{ rtrim(image_path_base(), '/').'/admin/assets/plugins/select2/css/select2.min.css' }}">
    <link rel="stylesheet" href="{{ rtrim(image_path_base(), '/').'/admin/assets/css/bootstrap-datetimepicker.min.css' }}">

    <link rel="stylesheet" href="{{ rtrim(image_path_base(), '/').'/admin/assets/css/dataTables.bootstrap4.min.css' }}">

    <link rel="stylesheet" href="{{ rtrim(image_path_base(), '/').'/admin/assets/plugins/fontawesome/css/fontawesome.min.css' }}">
    <link rel="stylesheet" href="{{ rtrim(image_path_base(), '/').'/admin/assets/plugins/fontawesome/css/all.min.css' }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ rtrim(image_path_base(), '/').'/admin/assets/css/style.css' }}">
    @stack('css')
    <style>
        .btn.ai-bill-upload-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 38px;
            padding: 8px 15px;
            border: 1px solid #ff9f43;
            border-radius: 5px;
            background: #ff9f43;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            line-height: 20px;
            white-space: nowrap;
            transition: background-color .2s, border-color .2s;
        }
        .btn.ai-bill-upload-btn:hover,
        .btn.ai-bill-upload-btn:focus-visible {
            background: #1b2850;
            border-color: #1b2850;
            color: #fff;
        }
        .btn.ai-bill-upload-btn:focus-visible {
            outline: 2px solid #ff9f43;
            outline-offset: 3px;
        }
        .purchase-page-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .purchase-page-actions .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            min-height: 38px; padding: 8px 15px; border-radius: 5px; line-height: 20px;
        }
        .purchase-page-actions .btn + .btn { margin-left: 0; }
        .purchase-entry-header { flex-wrap: wrap; gap: 16px; }
        .purchase-entry-header .gst-header { flex-wrap: wrap; gap: 16px; }
        @media (max-width: 575px) {
            .purchase-page-actions { width: 100%; }
            .purchase-page-actions .btn { flex: 1; }
        }
    </style>
</head>

<body style="min-height: 100vh; display: flex; flex-direction: column;">

    <div id="global-loader">
        <div class="whirly-loader"></div>
    </div>
    <style>
        /* Fast dismiss — avoid long full-screen block */
        #global-loader.is-hidden,
        #global-loader.hidden {
            display: none !important;
            visibility: hidden !important;
            pointer-events: none !important;
            opacity: 0 !important;
        }
        #global-loader {
            transition: opacity .12s ease;
        }
    </style>
    <script>
        (function () {
            var hidden = false;
            window.hideGlobalLoader = function () {
                if (hidden) return;
                hidden = true;
                var el = document.getElementById('global-loader');
                if (!el) return;
                el.classList.add('is-hidden');
                el.style.display = 'none';
            };
            // Hide as soon as DOM is interactive (don't wait for images / slow JS)
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', window.hideGlobalLoader);
            } else {
                window.hideGlobalLoader();
            }
            // Safety: never stick longer than 1.2s even if scripts hang
            setTimeout(window.hideGlobalLoader, 1200);
        })();
    </script>

    <div class="main-wrapper" style="flex: 1;">
        @include('layout.header')
        @include('layout.sidebar')

        <!-- Main Content Section -->
        <div class="page-wrapper">
            @yield('content')
            <style>
                .erp-app-footer {
                    background-color: #f4f4f4;
                    border-top: 1px solid #e5e7eb;
                    padding: 10px 20px;
                    text-align: center;
                    width: 100%;
                }

                .erp-footer-inner {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    gap: 4px;
                }

                .erp-footer-copy {
                    font-size: 13.5px;
                    font-weight: 600;
                    line-height: 1.4;
                    margin: 0;
                    color: #334155;
                    text-align: center;
                }

                .erp-footer-copy a {
                    color: inherit;
                    text-decoration: none;
                }

                .erp-footer-copy a:hover {
                    text-decoration: underline;
                }

                .erp-footer-links {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    justify-content: center;
                    gap: 4px 8px;
                    font-size: 12px;
                    line-height: 1.4;
                    color: #64748b;
                }

                .erp-footer-links a {
                    color: #64748b;
                    text-decoration: none;
                    font-weight: 500;
                    transition: color 0.15s ease;
                }

                .erp-footer-links a:hover,
                .erp-footer-links a.active {
                    color: #ff9f43;
                    text-decoration: underline;
                }

                .erp-footer-sep {
                    color: #cbd5e1;
                    user-select: none;
                }

                :root[data-theme="dark"] .erp-app-footer {
                    background-color: #0f172a !important;
                    border-top-color: #1e293b !important;
                }

                :root[data-theme="dark"] .erp-footer-copy {
                    color: #94a3b8 !important;
                }

                :root[data-theme="dark"] .erp-footer-links,
                :root[data-theme="dark"] .erp-footer-links a {
                    color: #94a3b8 !important;
                }

                :root[data-theme="dark"] .erp-footer-links a:hover,
                :root[data-theme="dark"] .erp-footer-links a.active {
                    color: #ff9f43 !important;
                }

                :root[data-theme="dark"] .erp-footer-sep {
                    color: #334155 !important;
                }

                @media (max-width: 991px) {
                    .erp-app-footer {
                        margin-left: 0 !important;
                        padding: 12px 16px 76px;
                    }
                }
            </style>
            <!-- Footer with copyright and legal links -->
            <footer class="erp-app-footer">
                <div class="erp-footer-inner">
                    <p class="erp-footer-copy">
                        &copy; {{ date('Y') }} <a href="https://www.fableadtech.com/" target="_blank" rel="noopener noreferrer">Copyright - Fablead Developers Technolab</a>
                    </p>
                    <div class="erp-footer-links">
                        <a href="{{ route('legal.terms') }}" class="{{ request()->routeIs('legal.terms') ? 'active' : '' }}">Terms &amp; Conditions</a>
                        <span class="erp-footer-sep">|</span>
                        <a href="{{ route('legal.privacy') }}" class="{{ request()->routeIs('legal.privacy') ? 'active' : '' }}">Privacy Policy</a>
                        <span class="erp-footer-sep">|</span>
                        <a href="{{ route('legal.refund') }}" class="{{ request()->routeIs('legal.refund') ? 'active' : '' }}">No Refund &amp; Cancellation Policy</a>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    @include('partials.helpline')
    @include('layout.footer')
    @stack('js')
</body>

</html>
