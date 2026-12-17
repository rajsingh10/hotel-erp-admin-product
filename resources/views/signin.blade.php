@php
    use App\Models\Setting;
    $settings = Setting::first();
    $imagePath = rtrim(env('ImagePath') ?? '', '/');
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
    <meta name="description" content="Fablead Inventory-Billing Software">
    <meta name="keywords"
        content="inventory management, billing system, invoice generator, purchase orders, inventory control, POS system, admin dashboard">
    <meta name="author" content="Fablead Developers Technolab">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login</title>

    <link rel="shortcut icon" type="image/x-icon" href="{{ $imagePath . '/admin/assets/img/favicon-192x192.webp' }}">

    {{-- Bootstrap CSS: local first, CDN fallback --}}
    <link rel="stylesheet" href="{{ asset('admin/assets/css/bootstrap.min.css') }}" id="bootstrap-css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" id="bootstrap-cdn-css" media="none">

    {{-- Font Awesome: local first, CDN always available as backup --}}
    <link rel="stylesheet" href="{{ asset('admin/assets/plugins/fontawesome/css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/plugins/fontawesome/css/all.min.css') }}" id="fa-local">
    {{-- FA CDN (always loaded as guaranteed fallback) --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>

    <link rel="stylesheet" href="{{ asset('admin/assets/css/style.css') }}?v={{ time() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap">

    {{-- Detect Bootstrap CSS 404 and activate CDN --}}
    <script>
        (function() {
            var testEl = document.createElement('span');
            testEl.className = 'd-none';
            testEl.style.display = 'block'; // bootstrap would override this
            document.head.appendChild(testEl);
            window.addEventListener('DOMContentLoaded', function() {
                var computed = window.getComputedStyle(testEl).display;
                if (computed !== 'none') {
                    // Bootstrap didn't load — activate CDN fallback
                    var cdn = document.getElementById('bootstrap-cdn-css');
                    if (cdn) cdn.removeAttribute('media');
                }
                document.head.removeChild(testEl);
            });
        })();
    </script>
    <style>
        :root {
            --auth-primary: #F7933A;
            --auth-primary-dark: #ea7417;
            --auth-secondary: #1F2937;
            --auth-muted: #667085;
            --auth-border: #d9dee8;
            --auth-input-bg: #e8f0fe;
            --auth-bg: #f7f8fb;
        }

        * {
            box-sizing: border-box;
        }

        body.account-page,
        body.account-page h1,
        body.account-page h2,
        body.account-page h3,
        body.account-page h4,
        body.account-page h5,
        body.account-page h6,
        body.account-page p,
        body.account-page a,
        body.account-page button,
        body.account-page input,
        body.account-page select,
        body.account-page textarea,
        body.account-page label,
        body.account-page table,
        body.account-page th,
        body.account-page td {
            font-family: 'Outfit', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif !important;
        }

        body.account-page strong,
        body.account-page b {
            font-weight: 700 !important;
        }

        html {
            height: 100%;
        }

        body.account-page {
            position: relative;
            display: flex;
            flex-direction: column;
            margin: 0;
            /* min-height: 100vh;
            min-height: 100dvh; */
            height: 100vh;
            height: 100dvh;
            padding: clamp(10px, 2.4vh, 24px) 20px clamp(8px, 1.7vh, 16px);
            /* overflow-y: auto; */
            overflow: hidden;
            color: var(--auth-secondary);
            font-family: 'Outfit', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background:
                radial-gradient(circle at 0% 68%, rgba(247, 147, 58, .10) 0 0, transparent 168px),
                radial-gradient(circle at 100% 78%, rgba(247, 147, 58, .12) 0 0, transparent 198px),
                linear-gradient(135deg, #ffffff 0%, #f6f8fb 46%, #ffffff 100%);
        }

        body.account-page::before,
        body.account-page::after {
            content: "";
            position: fixed;
            pointer-events: none;
            z-index: 0;
            opacity: .24;
        }

        body.account-page::before {
            top: -88px;
            left: -82px;
            width: 360px;
            height: 255px;
            border-radius: 0 0 100% 0;
            background: repeating-radial-gradient(ellipse at 0% 0%, transparent 0 13px, rgba(247, 147, 58, .55) 14px 15px, transparent 16px 24px);
        }

        body.account-page::after {
            right: -92px;
            bottom: -78px;
            width: 380px;
            height: 260px;
            border-radius: 100% 0 0 0;
            background: repeating-radial-gradient(ellipse at 100% 100%, transparent 0 13px, rgba(247, 147, 58, .52) 14px 15px, transparent 16px 24px);
        }

        .main-wrapper {
            position: relative;
            z-index: 1;
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .account-content,
        .login-wrapper {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
        }

        .login-wrapper .login-content {
            width: 100% !important;
            max-width: 465px !important;
            display: block !important;
        }

        .login-userset {
            position: relative;
            width: 100%;
            max-height: calc(100vh - 58px);
            max-height: calc(100dvh - 58px);
            padding: clamp(20px, 3vh, 26px) clamp(28px, 3.5vw, 38px);
            border: 0;
            border-radius: 22px;
            background: rgba(255, 255, 255, .92);
            box-shadow: 0 2px 8px rgba(31, 41, 55, .13);
            backdrop-filter: blur(16px);
        }

        .login-userset::before {
            content: "";
            position: absolute;
            top: -1px;
            left: 50%;
            width: 92px;
            height: 4px;
            border-radius: 0 0 999px 999px;
            transform: translateX(-50%);
            background: var(--auth-primary);
        }

        .login-logo {
            display: flex;
            justify-content: center;
            margin: 0 0 clamp(10px, 1.9vh, 18px);
            text-align: center;
        }

        .login-logo .logo-img {
            display: block;
            width: 180px;
            max-width: 80%;
            max-height: 80px;
            object-fit: contain;
            margin: 0 auto !important;
        }

        .login-userheading {
            margin-bottom: clamp(16px, 2.8vh, 24px);
            text-align: center;
        }

        .login-userheading h3 {
            margin: 0 0 clamp(5px, 1vh, 8px);
            color: var(--auth-secondary);
            font-size: clamp(24px, 3.8vh, 30px);
            line-height: 1.18;
            font-weight: 800;
            letter-spacing: 0;
        }

        .login-userheading h3 span {
            color: var(--auth-primary);
        }

        .login-userheading h4 {
            margin: 0;
            color: var(--auth-muted);
            font-size: clamp(13px, 1.9vh, 15px);
            line-height: 1.55;
            font-weight: 400;
        }

        .login-wrapper .login-content .form-login {
            margin-bottom: clamp(10px, 1.8vh, 15px) !important;
        }

        .login-wrapper .login-content .form-login label {
            display: block !important;
            margin-bottom: 4px !important;
            color: #111827 !important;
            font-size: 13.5px !important;
            font-weight: 600 !important;
        }

        .login-wrapper .login-content .form-login .form-addons,
        .login-wrapper .login-content .form-login .pass-group {
            position: relative !important;
            display: flex !important;
            align-items: center !important;
            min-height: 36px !important;
            height: 36px !important;
            border: 1px solid var(--auth-border) !important;
            border-radius: 8px !important;
            background: #fff !important;
            overflow: hidden !important;
            transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease !important;
        }

        .login-wrapper .login-content .form-login .form-addons:focus-within,
        .login-wrapper .login-content .form-login .pass-group:focus-within {
            border-color: rgba(247, 147, 58, .78) !important;
            box-shadow: 0 0 0 4px rgba(247, 147, 58, .14) !important;
        }

        .login-wrapper .login-content .form-login .pass-group {
            background: var(--auth-input-bg) !important;
        }

        .login-wrapper .login-content .form-login .form-addons::before,
        .login-wrapper .login-content .form-login .pass-group::before {
            content: "" !important;
            align-self: stretch !important;
            width: 46px !important;
            flex: 0 0 46px !important;
            border-right: 0 !important;
            background: #fff !important;
        }

        .login-wrapper .login-content .form-login .form-addons::after,
        .login-wrapper .login-content .form-login .pass-group::after {
            position: absolute !important;
            left: 16px !important;
            z-index: 2 !important;
            color: var(--auth-primary) !important;
            font-family: "Font Awesome 5 Free" !important;
            font-size: 14px !important;
            font-weight: 900 !important;
            line-height: 1 !important;
        }

        .login-wrapper .login-content .form-login .form-addons::after {
            content: "\f0e0" !important;
        }

        .login-wrapper .login-content .form-login .pass-group::after {
            content: "\f023" !important;
        }

        /* Complete reset for input fields inside forms to strip borders, outlines, shadows, and backgrounds */
        .login-wrapper .login-content .form-login input,
        .login-wrapper .login-content .form-login input:focus,
        .login-wrapper .login-content .form-login .form-addons input,
        .login-wrapper .login-content .form-login .form-addons input:focus,
        .login-wrapper .login-content .form-login .pass-group input,
        .login-wrapper .login-content .form-login .pass-group input:focus {
            width: 100% !important;
            height: 32px !important;
            min-width: 0 !important;
            padding: 0 14px 0 6px !important;
            border: 0 none !important;
            border-style: none !important;
            outline: 0 !important;
            color: var(--auth-secondary) !important;
            font-size: 14px !important;
            background: var(--auth-input-bg) !important;
            background-color: var(--auth-input-bg) !important;
            border-radius: 4px !important;
            margin: 2px 3px 2px 0 !important;
            box-shadow: none !important;
        }

        /* Prevent and override browser autofill backgrounds and borders */
        .login-wrapper .login-content .form-login input:-webkit-autofill,
        .login-wrapper .login-content .form-login input:-webkit-autofill:hover,
        .login-wrapper .login-content .form-login input:-webkit-autofill:focus,
        .login-wrapper .login-content .form-login input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 1000px var(--auth-input-bg) inset !important;
            -webkit-text-fill-color: var(--auth-secondary) !important;
            transition: background-color 5000s ease-in-out 0s !important;
        }

        .login-wrapper .login-content .form-login .form-addons input::placeholder,
        .login-wrapper .login-content .form-login .pass-group input::placeholder {
            color: #7a8597 !important;
        }

        .login-wrapper .login-content .form-login .form-addons img {
            display: none !important;
        }

        .login-wrapper .login-content .form-login .pass-group .toggle-password {
            position: static !important;
            transform: none !important;
            width: 40px !important;
            height: auto !important;
            flex: 0 0 40px !important;
            align-self: stretch !important;
            background: var(--auth-input-bg) !important;
            color: #8a94a6 !important;
            cursor: pointer !important;
            font-size: 13.5px !important;
            text-align: center !important;
            transition: color .2s ease !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .login-wrapper .login-content .form-login .pass-group .toggle-password:hover {
            color: var(--auth-primary) !important;
        }

        .signin-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-top: -1px;
            margin-bottom: clamp(14px, 2.5vh, 21px);
        }

        .remember-login {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin: 0;
            color: var(--auth-secondary);
            font-size: 14px;
            font-weight: 500;
            white-space: nowrap;
            cursor: pointer;
        }

        .remember-login input {
            width: 16px;
            height: 16px;
            margin: 0;
            accent-color: var(--auth-primary);
            cursor: pointer;
        }

        .forgot-link {
            color: var(--auth-primary-dark);
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: color .2s ease;
        }

        .forgot-link:hover,
        .forgot-link:focus {
            color: var(--auth-primary);
            text-decoration: none;
        }

        .login-wrapper .login-content .form-login .btn-login {
            width: 100% !important;
            min-height: clamp(42px, 6.5vh, 48px) !important;
            border: 0 !important;
            border-radius: 30px !important;
            color: #fff !important;
            background: linear-gradient(135deg, #ff9b45 0%, var(--auth-primary) 54%, #f47d23 100%) !important;
            box-shadow: 0 13px 26px rgba(247, 147, 58, .30) !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            letter-spacing: 0 !important;
            padding: 10px !important;
            transition: transform .2s ease, box-shadow .2s ease, filter .2s ease !important;
        }

        .login-wrapper .login-content .form-login .btn-login:hover,
        .login-wrapper .login-content .form-login .btn-login:focus {
            color: #fff !important;
            transform: translateY(-1px) !important;
            filter: saturate(1.04) !important;
            box-shadow: 0 16px 30px rgba(247, 147, 58, .36) !important;
            background: linear-gradient(135deg, #ff9b45 0%, var(--auth-primary) 54%, #f47d23 100%) !important;
        }

        .login-wrapper .login-content .form-login .btn-login:active {
            transform: translateY(0) !important;
        }

        .signin-arrow {
            margin-left: 12px;
            font-weight: 500;
        }

        .login-divider {
            display: flex;
            align-items: center;
            gap: 24px;
            margin: clamp(15px, 2.5vh, 22px) 0 clamp(10px, 1.8vh, 14px);
            color: #6b7280;
            font-size: 14px;
            font-weight: 500;
        }

        .login-divider::before,
        .login-divider::after {
            content: "";
            height: 1px;
            flex: 1;
            background: #e2e7ef;
        }

        #faceLoginBtn {
            width: 100% !important;
            min-height: clamp(42px, 6.3vh, 48px);
            border: 1px solid #e2e7ef !important;
            border-radius: 999px !important;
            background: #fff !important;
            color: var(--auth-secondary) !important;
            box-shadow: 0 8px 22px rgba(31, 41, 55, .07);
            font-size: 14px !important;
            font-weight: 700 !important;
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease, color .2s ease;
        }

        #faceLoginBtn i {
            color: var(--auth-primary);
            font-size: 15px !important;
        }

        #faceLoginBtn:hover,
        #faceLoginBtn:focus {
            border-color: rgba(247, 147, 58, .55) !important;
            color: var(--auth-primary-dark) !important;
            transform: translateY(-1px);
            box-shadow: 0 12px 26px rgba(31, 41, 55, .10);
        }

        #loginMessage,
        #faceLoginMessage {
            text-align: center;
            font-size: 13px;
            font-weight: 500;
        }

        .login-footer {
            position: relative;
            z-index: 1;
            flex: 0 0 auto;
            padding-top: clamp(6px, 1.4vh, 12px);
            text-align: center;
            color: #667085;
        }

        .login-footer h1 {
            margin: 0;
            font-size: 14px;
            font-weight: 600;
        }

        .login-footer a {
            color: inherit;
            text-decoration: none;
        }

        .login-footer h1:not(.login-footer-title) {
            display: none;
        }

        @media screen and (max-width: 768px) {
            body.account-page {
                padding: 12px 14px 10px;
            }

            .main-wrapper {
                min-height: 0;
            }

            .login-wrapper .login-content {
                width: 100% !important;
            }

            .login-userset {
                padding: 18px 22px;
                border-radius: 20px;
            }

            .login-logo .logo-img {
                width: 150px;
                max-width: 75%;
                max-height: 70px;
            }

            .login-userheading h3 {
                font-size: 28px;
            }

            .signin-options {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
            }
        }

        @media screen and (max-width: 420px) {
            .login-userset {
                padding: 16px 16px;
            }

            .login-userheading h3 {
                font-size: 26px;
            }

            .login-userheading h4 {
                font-size: 14px;
            }
        }

        @media screen and (max-height: 680px) {
            body.account-page {
                padding-top: 8px;
                padding-bottom: 6px;
            }

            .login-userset {
                padding-top: 16px;
                padding-bottom: 16px;
                border-radius: 18px;
            }

            .login-logo {
                margin-bottom: 8px;
            }

            .login-logo .logo-img {
                width: 135px;
                max-height: 65px;
            }

            .login-userheading {
                margin-bottom: 12px;
            }

            .login-userheading h3 {
                font-size: 23px;
                margin-bottom: 4px;
            }

            .login-userheading h4 {
                font-size: 12px;
            }

            .form-login {
                margin-bottom: 10px;
            }

            .form-addons,
            .pass-group {
                min-height: 36px;
                height: 36px;
            }

            .form-addons input,
            .pass-group input {
                height: 32px;
            }

            .signin-options {
                margin-bottom: 12px;
            }

            .btn-login,
            #faceLoginBtn {
                min-height: 40px;
            }

            .login-divider {
                margin: 12px 0 8px;
            }

            .login-footer h1 {
                font-size: 12px;
            }
        }
    </style>
</head>

<body class="account-page">

    <div class="main-wrapper">
        <div class="account-content">
            <div class="login-wrapper">
                <div class="login-content">
                    <div class="login-userset">
                        <!-- <div class="login-logo">
                            @if($settings?->logo)
                                <img src="{{ !empty($settings) && !empty($settings->logo) ? env('ImagePath').'/storage/' . $settings->logo : 'https://fableadtechnolabs.com/static/media/250x150%20(1).b3f5a4db48c7770366ef.webp' }}"
                                    alt="Shop Logo" class="logo-img"
                                    style="width:auto; max-width:200px; height:auto; max-height:80px; object-fit:contain; margin:0 auto; display:block;"
                                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                <div style="display:none; justify-content:center; align-items:center; width:82px; height:82px; border-radius:50%; background:linear-gradient(145deg,#dde6f5 0%,#c5d5ee 100%); border:3px solid #e2e8f0; margin:0 auto;">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="50" height="50" fill="none">
                                        <circle cx="32" cy="22" r="13" fill="#B8C9EE"/>
                                        <circle cx="32" cy="22" r="11" fill="#ccdaf5"/>
                                        <ellipse cx="32" cy="52" rx="20" ry="13" fill="#B8C9EE"/>
                                        <ellipse cx="32" cy="51" rx="18" ry="11" fill="#ccdaf5"/>
                                        <polygon points="29,37 35,37 37,53 32,57 27,53" fill="#F7933A"/>
                                        <polygon points="29,37 35,37 32,42" fill="#c96010"/>
                                    </svg>
                                </div>
                            @else
                                <div style="display:flex; justify-content:center; align-items:center; width:82px; height:82px; border-radius:50%; background:linear-gradient(145deg,#dde6f5 0%,#c5d5ee 100%); border:3px solid #e2e8f0; margin:0 auto;">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="50" height="50" fill="none">
                                        <circle cx="32" cy="22" r="13" fill="#B8C9EE"/>
                                        <circle cx="32" cy="22" r="11" fill="#ccdaf5"/>
                                        <ellipse cx="32" cy="52" rx="20" ry="13" fill="#B8C9EE"/>
                                        <ellipse cx="32" cy="51" rx="18" ry="11" fill="#ccdaf5"/>
                                        <polygon points="29,37 35,37 37,53 32,57 27,53" fill="#F7933A"/>
                                        <polygon points="29,37 35,37 32,42" fill="#c96010"/>
                                    </svg>
                                </div>
                            @endif
                        </div> -->
                        <div class="login-logo">
                            <img src="{{ $imagePath . '/admin/assets/img/Fablead_ERP_2048x1024.webp' }}"
                                alt="Fablead ERP Logo" class="logo-img">
                        </div>
                        <div class="login-userheading">
                            <h3>Welcome <span>Back</span></h3>
                            <h4>Please sign in to your account to continue</h4>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success mb-3">{{ session('success') }}</div>
                        @endif

                        <form id="loginForm">
                            <div class="form-login">
                                <label>Username</label>
                                <div class="form-addons">
                                    <input type="text" id="username" name="username" placeholder="Enter your username" autocomplete="username">
                                    <img src="{{ $imagePath . '/admin/assets/img/icons/users1.svg' }}" alt="img" onerror="this.src='{{ $imagePath . '/admin/assets/img/icons/mail.svg' }}'">
                                </div>
                                <small id="usernameError" class="text-danger"></small>
                            </div>

                            <div class="form-login">
                                <label>Password</label>
                                <div class="pass-group">
                                    <input type="password" id="password" class="pass-input"
                                        placeholder="Enter your password">
                                    <span class="fas toggle-password fa-eye-slash" id="togglePasswordBtn" style="cursor:pointer;"></span>
                                </div>
                                <small id="passwordError" class="text-danger"></small>
                            </div>

                            <div class="signin-options">
                                <label class="remember-login">
                                    <input type="checkbox" id="remember">
                                    <span>Remember me</span>
                                </label>
                            </div>

                            <div class="form-login">
                                <button type="submit" class="btn btn-login">Sign In <i class="fa fa-arrow-right-to-bracket"></i></button>
                            </div>

                            <div id="loginMessage" class="text-danger"></div>

                            {{-- ── Face Login ─────────────────────────────────────── --}}
                            <!-- <div class="form-login mt-2">
                                <div class="login-divider">
                                    <span>or continue with</span>
                                </div>
                                <button type="button" id="faceLoginBtn"
                                    style="width:100%;padding:13px 20px;border-radius:10px;border:2px solid #ff9f43;
                                           background:#fff;color:#f97316;font-weight:700;font-size:14px;
                                           cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;
                                           transition:all .2s ease;">
                                    <i class="fas fa-camera" style="font-size:15px;"></i> Login with Face
                                </button>
                                <div id="faceLoginMessage" class="text-danger mt-2" style="font-size:13px;"></div>
                            </div> -->
                        </form>

                        <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="font-size: 12px; color: #64748b;">
                            <a href="{{ route('legal.refund') }}" class="legal-policy-modal-link" data-policy-title="No Refund &amp; Cancellation Policy" style="color: #64748b; text-decoration: none;">No Refund &amp; Cancellation Policy</a>
                            <div class="d-flex gap-2">
                                <a href="{{ route('legal.terms') }}" class="legal-policy-modal-link" data-policy-title="Terms &amp; Conditions" style="color: #64748b; text-decoration: none;">Terms &amp; Conditions</a>
                                <span>|</span>
                                <a href="{{ route('legal.privacy') }}" class="legal-policy-modal-link" data-policy-title="Privacy Policy" style="color: #64748b; text-decoration: none;">Privacy Policy</a>
                            </div>
                        </div>

                        @php
                            $loginHelpline = helpline_settings();
                            $loginPhoneHref = str_starts_with((string) ($loginHelpline['phone_href'] ?? ''), 'tel:')
                                ? $loginHelpline['phone_href']
                                : 'tel:' . ($loginHelpline['phone_href'] ?? '+919824734531');
                        @endphp
                        @if ($loginHelpline['is_active'] ?? true)
                            <div class="mt-3" style="background: #fff8f2; border: 1px dashed #fed7aa; border-radius: 12px; padding: 10px 14px; font-size: 12.5px; color: #334155;">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-1 mb-1">
                                    <span style="font-weight: 700; color: #ea580c;">
                                        <i class="fas fa-headset me-1"></i> Helpline Support
                                    </span>
                                    <a href="{{ $loginPhoneHref }}" style="font-weight: 700; color: #1b2850; text-decoration: none;">
                                        <i class="fas fa-phone-alt me-1" style="color: #f97316; font-size: 11px;"></i>{{ $loginHelpline['phone'] ?? '+91 9824734531' }}
                                    </a>
                                </div>
                                <div style="font-size: 11.5px; color: #64748b; line-height: 1.4;">
                                    <strong>Mon–Fri:</strong> {{ $loginHelpline['schedule']['mon_fri']['time_text'] ?? ($loginHelpline['monday_friday_timing'] ?? '10:00 AM – 6:00 PM') }}
                                    <span class="mx-1">|</span>
                                    <strong>Sat:</strong> {{ $loginHelpline['schedule']['saturday']['time_text'] ?? ($loginHelpline['saturday_timing'] ?? '10:00 AM – 1:00 PM') }}
                                </div>
                            </div>
                        @endif

                    </div>
                </div>
            </div>
        </div>
    </div>
    <footer class="login-footer">
        <h1 class="login-footer-title">&copy; <?= date('Y') ?> <a href="https://www.fableadtech.com/" target="_blank">Copyright - Fablead Developers Technolab</a></h1>
        <h1 style="font-size: 14px; font-weight: 600; margin: 0;">© <?= date('Y') ?> <a href="https://fableadtechnolabs.com" target="_blank" style="color: inherit; text-decoration: none;">Copyright - Fablead Developers Technolab</a></h1>
    </footer>

    <!-- face-api.js from CDN -->
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>

    {{-- jQuery: local first, CDN fallback if local returns 404 --}}
    <script src="{{ asset('admin/assets/js/jquery-3.6.0.min.js') }}"></script>
    <script>window.jQuery || document.write('<script src="https://code.jquery.com/jquery-3.6.0.min.js"><\/script>')</script>

    <script src="{{ asset('admin/assets/js/feather.min.js') }}"></script>

    {{-- Bootstrap JS: local first, CDN fallback --}}
    <script src="{{ asset('admin/assets/js/bootstrap.bundle.min.js') }}"></script>
    <script>if (typeof bootstrap === 'undefined') { document.write('<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"><\/script>') }</script>

    <script src="{{ asset('admin/assets/js/script.js') }}"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    {{-- ── Face Recognition Modal & Script Partials ─────── --}}
    @include('partials.face-recognition-modal')
    @include('partials.face-recognition-script')

    <script>
        $(document).ready(function () {
            // ── Password Show / Hide Toggle ────────────────────────────
            // $('#togglePasswordBtn').on('click', function () {
            //     var $input = $('#password');
            //     var isHidden = $input.attr('type') === 'password';
            //     $input.attr('type', isHidden ? 'text' : 'password');
            //     $(this).toggleClass('fa-eye-slash fa-eye');
            // });
            $('#togglePasswordBtn').on('click', function (e) {
                e.stopImmediatePropagation();

                let input = document.getElementById("password");

                if (input.type === "password") {
                    input.type = "text";
                    $(this).removeClass('fa-eye-slash').addClass('fa-eye');
                } else {
                    input.type = "password";
                    $(this).removeClass('fa-eye').addClass('fa-eye-slash');
                }
            });
            function getCurrentLocation() {
                return new Promise(function (resolve) {
                    if (!navigator.geolocation) {
                        resolve({ latitude: null, longitude: null, location_name: null });
                        return;
                    }

                    navigator.geolocation.getCurrentPosition(function (position) {
                        resolve({
                            latitude: position.coords.latitude,
                            longitude: position.coords.longitude,
                            location_name: null,
                        });
                    }, function () {
                        resolve({ latitude: null, longitude: null, location_name: null });
                    }, {
                        enableHighAccuracy: true,
                        timeout: 7000,
                        maximumAge: 0
                    });
                });
            }

            /* ── Normal username/password login ─────────────────────────── */
            $("#loginForm").submit(function (e) {
                e.preventDefault();

                let username = ($("#username").val() || $("#email").val() || "").trim();
                let password = $("#password").val().trim();
                $("#usernameError, #emailError, #passwordError, #loginMessage").text("");

                if (!username) {
                    $("#usernameError, #emailError").text("Username is required.");
                    return;
                }
                if (!password) {
                    $("#passwordError").text("Password is required.");
                    return;
                }

                let $submitBtn = $("#loginForm button[type='submit']");
                let originalText = $submitBtn.html();
                $submitBtn.html('<span class="spinner-border spinner-border-sm"></span> Logging in...').prop("disabled", true);

                async function performLogin(forceLogin = false) {
                    const location = await getCurrentLocation();

                    $.ajax({
                        url: "{{ url('/') }}",
                        type: "POST",
                        dataType: "json",
                        data: {
                            username: username,
                            email: username,
                            password: password,
                            force: forceLogin ? 1 : 0,
                            latitude: location.latitude,
                            longitude: location.longitude,
                            location_name: location.location_name,
                            _token: $('meta[name="csrf-token"]').attr('content'),
                        },
                        success: function (response) {
                            console.log("Response:", response);

                            // ⚠️ Show warning popup if already checked in/out
                            if (response.warning && response.status === true && !forceLogin) {
                                Swal.fire({
                                    title: "Warning",
                                    text: response.message,
                                    icon: "warning",
                                    showCancelButton: true,
                                    confirmButtonText: "Yes, log me in",
                                    cancelButtonText: "Cancel"
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        performLogin(true);
                                    }
                                });
                                return;
                            }

                            // ✅ Successful login
                            if (response.status && response.token) {
                                localStorage.setItem("authToken", response.token);
                                localStorage.setItem("token", response.token);

                                if (response.user && response.user.role === "admin") {
                                    localStorage.removeItem("selectedSubAdminId");
                                    window.location.href = response.redirect;
                                } else if (response.user) {
                                    const selectedId = response.user.branch_id ?? response.user.id;
                                    localStorage.setItem("selectedSubAdminId", selectedId);

                                    // Set sub-branch session
                                    $.post('/set-subadmin-session', {
                                        _token: $('meta[name="csrf-token"]').attr('content'),
                                        subAdminId: selectedId
                                    }, function() {
                                        window.location.href = response.redirect;
                                    });
                                } else {
                                    window.location.href = response.redirect;
                                }
                            } else if (response.error) {
                                $("#loginMessage").text(response.error).css("color", "red");
                            }
                        },
                        error: function (xhr) {
                            console.error("Error:", xhr.responseText);
                            let res = xhr.responseJSON;
                            let msg = res?.message || res?.error || "Login failed.";
                            if (res?.is_expired || (msg && msg.toLowerCase().includes('expired'))) {
                                showExpiredPlanModal(res || { error: msg });
                            } else if (res?.license_required) {
                                msg += ' Go to <a href="{{ url('/license') }}">/license</a> to activate.';
                            }
                            $("#loginMessage").html(msg).css("color", "red");
                        },
                        complete: function () {
                            $submitBtn.html(originalText).prop("disabled", false);
                        }
                    });
                }

                performLogin(false);
            });

            /* ── Face Login ──────────────────────────────────────────── */
            const $faceBtn = $('#faceLoginBtn');
            const $faceMsgBox = $('#faceLoginMessage');

            $faceBtn.on('click', function () {
                $faceMsgBox.text('');
                let fr;
                try {
                    fr = window.OmsaiFaceRecognition.init();
                } catch (err) {
                    $faceMsgBox.text('Face recognition UI failed to initialise. Please refresh.');
                    return;
                }

                fr.open({
                    title:        'Login with Face',
                    subtitle:     'Look straight at the camera. We will log you in automatically.',
                    autoDetect:   true,
                    onCapture: async function (descriptor, modal) {
                        modal.setStatus('⏳ Verifying face...', 'info');

                        try {
                            const location = await getCurrentLocation();
                            const response = await $.ajax({
                                url:  '{{ route("auth.face-login") }}',
                                type: 'POST',
                                contentType: 'application/json',
                                data: JSON.stringify({
                                    face_descriptor: descriptor,
                                    latitude: location.latitude,
                                    longitude: location.longitude,
                                    location_name: location.location_name,
                                    _token: $('meta[name="csrf-token"]').attr('content'),
                                }),
                                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                            });

                            if (response.status && response.redirect) {
                                modal.setStatus('✅ Face matched! Redirecting...', 'success');

                                // Store auth data same as password login
                                if (response.token) {
                                    localStorage.setItem('authToken', response.token);
                                    localStorage.setItem('token', response.token);
                                }
                                if (response.user) {
                                    const role = (response.user.role || '').toLowerCase();
                                    if (role === 'admin' || role === 'staff' || role === 'hr') {
                                        if (role === 'admin') {
                                            localStorage.removeItem('selectedSubAdminId');
                                        } else {
                                            const selectedId = response.user.branch_id ?? response.user.id;
                                            localStorage.setItem('selectedSubAdminId', selectedId);
                                        }
                                        setTimeout(() => {
                                            modal.close();
                                            window.location.href = response.redirect;
                                        }, 800);
                                    } else {
                                        const selectedId = response.user.branch_id ?? response.user.id;
                                        localStorage.setItem('selectedSubAdminId', selectedId);

                                        // Set sub-branch session
                                        $.post('/set-subadmin-session', {
                                            _token: $('meta[name="csrf-token"]').attr('content'),
                                            subAdminId: selectedId
                                        }, function() {
                                            setTimeout(() => {
                                                modal.close();
                                                window.location.href = response.redirect;
                                            }, 800);
                                        }).fail(function() {
                                            // Fallback redirect if post fails (e.g. CSRF mismatch)
                                            setTimeout(() => {
                                                modal.close();
                                                window.location.href = response.redirect;
                                            }, 800);
                                        });
                                    }
                                } else {
                                    setTimeout(() => {
                                        modal.close();
                                        window.location.href = response.redirect;
                                    }, 800);
                                }
                            } else {
                                throw new Error(response.error || 'Face login failed.');
                            }
                        } catch (err) {
                            const msg = err.responseJSON?.error || err.responseJSON?.message || err.message || 'Face login failed.';
                            throw new Error(msg);
                        }
                    },
                });
            });

            // Hover effects for face login button
            $faceBtn.on('mouseenter', function () {
                $(this).css({ 'background': 'linear-gradient(135deg,#ff9f43,#f97316)', 'color': '#fff' });
            }).on('mouseleave', function () {
                $(this).css({ 'background': '#fff', 'color': '#f97316' });
            });

        });
    </script>
    <!-- Expired Subscription Plan Modal -->
    <div class="modal fade" id="expiredPlanModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
            <div class="modal-content border-0" style="border-radius: 20px; padding: 28px 24px 24px; position: relative; box-shadow: 0 20px 50px rgba(0,0,0,0.25);">
                <button type="button" data-bs-dismiss="modal" aria-label="Close" style="position: absolute; top: 16px; right: 16px; width: 32px; height: 32px; border-radius: 50%; background: #f1f5f9; border: none; outline: none; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 14px; cursor: pointer; transition: all 0.2s ease; z-index: 10; box-shadow: none;" onmouseover="this.style.background='#e2e8f0'; this.style.color='#0f172a';" onmouseout="this.style.background='#f1f5f9'; this.style.color='#64748b';">
                    <i class="fas fa-times"></i>
                </button>
                <div class="modal-body p-0 text-center">
                    <div style="width: 58px; height: 58px; border-radius: 50%; background: #ff5252; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 30px; font-weight: 800; margin: 0 auto 16px; box-shadow: 0 8px 20px rgba(255, 82, 82, 0.35);">
                        !
                    </div>
                    <h3 style="font-size: 22px; font-weight: 800; color: #1e293b; margin-bottom: 12px; font-family: 'Outfit', sans-serif;">
                        Subscription Plan Expired
                    </h3>
                    <p id="expiredModalMsg" style="font-size: 14px; color: #64748b; margin-bottom: 20px; line-height: 1.5;">
                        Your subscription plan has expired. Please renew your plan to continue using the system.
                    </p>
                    <div style="background: #f8fafc; border-left: 4px solid #ef4444; border-radius: 12px; padding: 14px 18px; margin-bottom: 22px; text-align: left;">
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size: 14px;">
                            <span style="color: #475569; font-weight: 500;">Plan:</span>
                            <strong id="expiredModalPlanName" style="color: #ef4444; font-weight: 700;">Starter</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size: 14px;">
                            <span style="color: #475569; font-weight: 500;">Expires On:</span>
                            <strong id="expiredModalEndDate" style="color: #ef4444; font-weight: 700;">N/A</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center" style="font-size: 14px;">
                            <span style="color: #475569; font-weight: 500;">Status:</span>
                            <span class="badge bg-danger">Expired</span>
                        </div>
                        <div id="expiredModalCycleWrap" class="mt-2 pt-2 border-top" style="font-size: 13px;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span style="color: #475569; font-weight: 500;">Renewal Amount:</span>
                                <strong id="expiredModalRenewalAmount" style="color: #ef4444; font-weight: 700;">-</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center" style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 8px; padding: 6px 10px; margin-top: 6px; font-size: 12px;">
                                <span style="color: #9a3412; font-weight: 600;"><i class="fas fa-calculator me-1"></i> Duration &amp; Math:</span>
                                <strong id="expiredModalMath" style="color: #c2410c;">-</strong>
                            </div>
                        </div>
                    </div>

                    <button type="button" id="expiredModalRenewBtn" class="btn w-100 text-white fw-bold py-2.5 mb-3" style="background: linear-gradient(135deg, #f97316, #ea580c); border: none; border-radius: 10px; font-size: 15px; box-shadow: 0 4px 12px rgba(234, 88, 12, 0.35);">
                        <i class="fas fa-sync-alt me-2"></i> <span id="expiredModalRenewBtnText">Renew Plan Now</span>
                    </button>

                    @php
                        $modalHelpline = helpline_settings();
                        $modalPhoneHref = str_starts_with((string) ($modalHelpline['phone_href'] ?? ''), 'tel:')
                            ? $modalHelpline['phone_href']
                            : 'tel:' . ($modalHelpline['phone_href'] ?? '+919824734531');
                    @endphp
                    @if ($modalHelpline['is_active'] ?? true)
                    <div style="text-align: left; background: #fff5f5; border-radius: 12px; padding: 14px 16px; border: 1px dashed #fca5a5;">
                        <h5 style="color: #f97316; font-size: 15px; font-weight: 700; margin-bottom: 10px;">
                            Contact us to Renew:
                        </h5>
                        <p style="font-size: 14px; color: #334155; margin-bottom: 8px; font-weight: 600;">
                            <a href="{{ $modalPhoneHref }}" style="color: inherit; text-decoration: none;">
                                <i class="fas fa-phone me-2" style="color: #f97316;"></i> {{ $modalHelpline['phone'] ?? '+91 9824734531' }}
                            </a>
                        </p>
                        <p style="font-size: 14px; color: #334155; margin-bottom: 8px; font-weight: 600;">
                            <a href="mailto:{{ $modalHelpline['email'] ?? 'info@fableadtechnolabs.com' }}" style="color: inherit; text-decoration: none;">
                                <i class="fas fa-envelope me-2" style="color: #f97316;"></i> {{ $modalHelpline['email'] ?? 'info@fableadtechnolabs.com' }}
                            </a>
                        </p>
                        <p style="font-size: 12px; color: #64748b; margin-bottom: 0;">
                            <i class="far fa-clock me-2" style="color: #f97316;"></i> Mon–Fri: {{ $modalHelpline['schedule']['mon_fri']['time_text'] ?? '10:00 AM – 6:00 PM' }} | Sat: {{ $modalHelpline['schedule']['saturday']['time_text'] ?? '10:00 AM – 1:00 PM' }}
                        </p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        window.expiredPlanData = {
            email: '',
            username: '',
            password: '',
            plan_name: 'Starter',
            end_date: '',
            renewal_amount: 0,
            unit_renewal_price: 0,
            cycles: 1,
            billing_cycle: 'Monthly',
            razorpay_key_id: '',
            user_name: '',
            user_mobile: '',
            suggested_end_date: ''
        };

        function showExpiredPlanModal(messageOrPayload, planName, endDate, renewalSchedule) {
            console.log('Expired Plan Modal Payload:', messageOrPayload);
            var data = (messageOrPayload && typeof messageOrPayload === 'object' && !Array.isArray(messageOrPayload))
                ? messageOrPayload
                : {
                    error: messageOrPayload,
                    plan_name: planName,
                    end_date: endDate,
                    renewal_schedule: renewalSchedule
                };

            var msg = data.error || data.message || '';
            var resolvedPlanName = data.plan_name || planName || '';
            var resolvedEndDate = data.end_date || data.expiry_date || endDate || '';
            var schedule = data.renewal_schedule || renewalSchedule || null;

            var inputUsername = ($('#username').val() || $('#email').val() || $('input[name="username"]').val() || $('input[name="email"]').val() || '').trim();
            var inputPassword = ($('#password').val() || '').trim();

            window.expiredPlanData.username = data.username || inputUsername;
            window.expiredPlanData.email = data.user_email || data.email || '';
            window.expiredPlanData.password = inputPassword;
            window.expiredPlanData.plan_name = (resolvedPlanName && resolvedPlanName !== 'null' && resolvedPlanName !== 'undefined') ? resolvedPlanName : 'Starter';
            window.expiredPlanData.end_date = (resolvedEndDate && resolvedEndDate !== 'null' && resolvedEndDate !== 'undefined') ? resolvedEndDate : 'N/A';
            window.expiredPlanData.billing_cycle = data.billing_cycle || 'Monthly';
            if (data.razorpay_key_id) {
                window.expiredPlanData.razorpay_key_id = data.razorpay_key_id;
            }
            window.expiredPlanData.user_name = data.user_name || '';
            window.expiredPlanData.user_mobile = data.user_mobile || '';

            if (msg) {
                $("#expiredModalMsg").text(msg);
            }
            $("#expiredModalPlanName").text(window.expiredPlanData.plan_name);
            $("#expiredModalEndDate").text(window.expiredPlanData.end_date);

            if (schedule && typeof schedule === 'object') {
                var totalCycles = parseInt(schedule.total_cycles || 1, 10);
                var unitPrice = parseFloat(schedule.unit_renewal_price || 0);
                var totalAmount = parseFloat(schedule.total_renewal_amount || schedule.expected_base_amount || (unitPrice * totalCycles));
                var formattedTotal = '₹' + totalAmount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                var formattedUnit = '₹' + unitPrice.toLocaleString('en-IN', { maximumFractionDigits: 2 });
                var cycleLabel = totalCycles + ' Month' + (totalCycles > 1 ? 's' : '');
                $("#expiredModalRenewalAmount").text(formattedTotal);
                $("#expiredModalMath").text(formattedUnit + ' × ' + cycleLabel + ' = ' + formattedTotal);
                $("#expiredModalRenewBtnText").text('Renew Plan Now (' + formattedTotal + ')');
                $("#expiredModalCycleWrap").removeClass('d-none');
                $("#expiredModalRenewBtn").data('amount', totalAmount).data('cycles', totalCycles).data('periodStart', (schedule && schedule.previous_end_date) ? schedule.previous_end_date : '').data('periodEnd', (schedule && schedule.suggested_end_date) ? schedule.suggested_end_date : '');
                window.expiredPlanData.renewal_amount = totalAmount;
                window.expiredPlanData.unit_renewal_price = unitPrice;
                window.expiredPlanData.cycles = totalCycles;
                window.expiredPlanData.suggested_end_date = schedule.suggested_end_date || '';
            } else if (parseFloat(data.renewal_amount || 0) > 0) {
                var fallbackAmount = parseFloat(data.renewal_amount);
                var formattedFallback = '₹' + fallbackAmount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                $("#expiredModalRenewalAmount").text(formattedFallback);
                $("#expiredModalMath").text(formattedFallback);
                $("#expiredModalRenewBtnText").text('Renew Plan Now (' + formattedFallback + ')');
                $("#expiredModalCycleWrap").removeClass('d-none');
                $("#expiredModalRenewBtn").removeClass('d-none').data('amount', fallbackAmount).data('cycles', 1);
                window.expiredPlanData.renewal_amount = fallbackAmount;
                window.expiredPlanData.cycles = 1;
                window.expiredPlanData.suggested_end_date = '';
            } else {
                $("#expiredModalRenewalAmount").text('-');
                $("#expiredModalMath").text('-');
                $("#expiredModalRenewBtnText").text('Renew Plan Now');
                $("#expiredModalRenewBtn").data('amount', 0).data('cycles', 1);
                window.expiredPlanData.renewal_amount = 0;
                window.expiredPlanData.cycles = 1;
                window.expiredPlanData.suggested_end_date = '';
            }

            var modalEl = document.getElementById('expiredPlanModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                var myModal = bootstrap.Modal.getOrCreateInstance(modalEl, {
                    backdrop: 'static',
                    keyboard: true
                });
                myModal.show();
            }
        }
    </script>

    @if (session('error') && (str_contains(session('error'), 'expired') || str_contains(session('error'), 'plan')))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                showExpiredPlanModal({
                    error: @json(session('error')),
                    plan_name: @json(session('plan_name')),
                    end_date: @json(session('end_date')),
                    renewal_amount: @json(session('renewal_amount', 0)),
                    billing_cycle: @json(session('billing_cycle', 'Monthly')),
                    razorpay_key_id: @json(session('razorpay_key_id', '')),
                    user_email: @json(session('user_email', '')),
                    user_name: @json(session('user_name', '')),
                    user_mobile: @json(session('user_mobile', '')),
                    username: @json(session('username', '')),
                    renewal_schedule: @json(session('renewal_schedule'))
                });
            });
        </script>
    @endif
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        (function () {
            function startExpiredRenewalPayment(allowClientMode) {
                var $btn = $('#expiredModalRenewBtn');
                var amount = parseFloat($btn.data('amount') || window.expiredPlanData.renewal_amount || 0);
                var cycles = parseInt($btn.data('cycles') || window.expiredPlanData.cycles || 1, 10);
                var loginInput = ($('#username').val() || $('#email').val() || $('input[name="username"]').val() || $('input[name="email"]').val() || '').trim();
                var userEmail = (window.expiredPlanData.email || '').trim();
                var username = (window.expiredPlanData.username || loginInput || '').trim();

                if (amount <= 0) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Renewal Unavailable', 'Renewal amount is 0. Please contact support.', 'warning');
                    } else {
                        alert('Renewal amount is 0. Please contact support.');
                    }
                    return;
                }

                var formattedTotal = '₹' + amount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                var origHtml = '<i class="fas fa-sync-alt me-2"></i> <span id="expiredModalRenewBtnText">Renew Plan Now (' + formattedTotal + ')</span>';
                $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span> Initializing Payment...');

                var csrfToken = $('meta[name="csrf-token"]').attr('content') || "{{ csrf_token() }}";

                $.ajax({
                    url: "{{ route('plans.razorpay.createOrder') }}",
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        _token: csrfToken,
                        client_id: window.expiredPlanData.client_id || '',
                        email: userEmail || username,
                        username: username,
                        amount: amount,
                        cycles: cycles,
                        payment_type: 'renewal',
                        allow_client_mode: allowClientMode ? 1 : 0
                    },
                    success: function (orderRes) {
                        var ok = orderRes.status || orderRes.success;
                        var order = orderRes.data || orderRes.order || orderRes;
                        if (!ok || !order) {
                            $btn.prop('disabled', false).html(origHtml);
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({ icon: 'error', title: 'Order Initialization Error', text: orderRes.message || 'Unable to initialize Razorpay payment.' });
                            } else {
                                alert(orderRes.message || 'Unable to initialize Razorpay payment.');
                            }
                            return;
                        }

                        var rzpKey = order.key_id || order.key || window.expiredPlanData.razorpay_key_id;
                        if (!rzpKey) {
                            $btn.prop('disabled', false).html(origHtml);
                            if (typeof Swal !== 'undefined') {
                                Swal.fire('Configuration Error', 'Razorpay Key ID is missing. Please contact support.', 'error');
                            } else {
                                alert('Razorpay Key ID is missing. Please contact support.');
                            }
                            return;
                        }

                        var options = {
                            key: rzpKey,
                            amount: order.amount,
                            currency: order.currency || 'INR',
                            name: order.name || 'Fablead Developers Technolab',
                            description: order.description || ('Subscription Renewal (' + cycles + ' Month' + (cycles > 1 ? 's' : '') + ')'),
                            prefill: {
                                name: (order.prefill && order.prefill.name) ? order.prefill.name : (window.expiredPlanData.user_name || ''),
                                email: (order.prefill && order.prefill.email) ? order.prefill.email : userEmail,
                                contact: (order.prefill && order.prefill.contact) ? order.prefill.contact : (window.expiredPlanData.user_mobile || '9824734531')
                            },
                            theme: { color: '#f97316' },
                            handler: function (payResponse) {
                                $btn.html('<span class="spinner-border spinner-border-sm me-2"></span> Verifying & Renewing Plan...');
                                $.ajax({
                                    url: "{{ route('plans.razorpay.verify') }}",
                                    type: 'POST',
                                    dataType: 'json',
                                    data: {
                                        _token: csrfToken,
                                        client_id: window.expiredPlanData.client_id || '',
                                        email: userEmail || username,
                                        username: username,
                                        amount: amount,
                                        unit_amount: window.expiredPlanData.unit_renewal_price || '',
                                        cycles: cycles,
                                        new_end_date: window.expiredPlanData.suggested_end_date || '',
                                        plan_name: window.expiredPlanData.plan_name,
                                        billing_cycle: window.expiredPlanData.billing_cycle,
                                        payment_type: 'renewal',
                                        razorpay_order_id: payResponse.razorpay_order_id || (order.order_id || ''),
                                        razorpay_payment_id: payResponse.razorpay_payment_id,
                                        razorpay_signature: payResponse.razorpay_signature || ''
                                    },
                                    success: function (vRes) {
                                        if (vRes.status || vRes.success) {
                                            var modalEl = document.getElementById('expiredPlanModal');
                                            var modalInstance = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;
                                            if (modalInstance) modalInstance.hide();
                                            if (typeof Swal !== 'undefined') {
                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Plan Renewed Successfully!',
                                                    html: 'Your plan <strong>' + (vRes.plan_name || window.expiredPlanData.plan_name) + '</strong> has been renewed until <strong>' + (vRes.new_end_date || '') + '</strong>.',
                                                    showConfirmButton: false,
                                                    timer: 2200
                                                }).then(function () {
                                                    if ($('#loginForm').length) {
                                                        $('#loginForm').trigger('submit');
                                                    } else {
                                                        window.location.reload();
                                                    }
                                                });
                                            } else {
                                                alert(vRes.message || 'Plan renewed successfully! Signing you in...');
                                                if ($('#loginForm').length) {
                                                    $('#loginForm').trigger('submit');
                                                } else {
                                                    window.location.reload();
                                                }
                                            }
                                        } else {
                                            $btn.prop('disabled', false).html(origHtml);
                                            if (typeof Swal !== 'undefined') {
                                                Swal.fire('Renewal Failed', vRes.message || 'Payment verification failed.', 'error');
                                            } else {
                                                alert(vRes.message || 'Payment verification failed.');
                                            }
                                        }
                                    },
                                    error: function (xhr) {
                                        $btn.prop('disabled', false).html(origHtml);
                                        var errMsg = xhr.responseJSON?.message || xhr.responseJSON?.error || 'Payment verification failed.';
                                        if (typeof Swal !== 'undefined') {
                                            Swal.fire('Verification Error', errMsg, 'error');
                                        } else {
                                            alert(errMsg);
                                        }
                                    }
                                });
                            },
                            modal: {
                                ondismiss: function () {
                                    $btn.prop('disabled', false).html(origHtml);
                                }
                            }
                        };

                        if (order.order_id && !String(order.order_id).startsWith('client_ord_')) {
                            options.order_id = order.order_id;
                        }

                        try {
                            var rzp = new Razorpay(options);
                            rzp.open();
                        } catch (err) {
                            $btn.prop('disabled', false).html(origHtml);
                            alert('Could not open Razorpay checkout: ' + err.message);
                        }
                    },
                    error: function (xhr) {
                        $btn.prop('disabled', false).html(origHtml);
                        var msg = xhr.responseJSON?.message || xhr.responseJSON?.error || 'Failed to create payment order.';
                        alert(msg);
                    }
                });
            }

            $('#expiredModalRenewBtn').on('click', function (e) {
                e.preventDefault();
                startExpiredRenewalPayment(false);
            });
        })();
    </script>

    <!-- Legal Policy Modal -->
    <style>
        #legalPolicyModalBody > h1:first-child,
        #legalPolicyModalBody > h2:first-child,
        #legalPolicyModalBody > h3:first-child,
        #legalPolicyModalBody > h4:first-child {
            display: none;
        }
        #legalPolicyModalBody > p:first-of-type {
            color: #475569;
            font-size: 13px;
            margin-bottom: 10px;
        }
        #legalPolicyModalBody p {
            margin-bottom: 6px;
        }
        #legalPolicyModalBody ol {
            list-style: none;
            padding-left: 0;
            margin: 0 0 10px 0;
            counter-reset: modal-policy-item;
        }
        #legalPolicyModalBody ol > li {
            counter-increment: modal-policy-item;
            position: relative;
            background: #fafafa;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 8px 12px 8px 40px;
            margin-bottom: 6px;
            color: #475569;
            font-size: 13px;
            line-height: 1.45;
        }
        #legalPolicyModalBody ol > li::before {
            content: counter(modal-policy-item);
            position: absolute;
            left: 10px;
            top: 8px;
            width: 22px;
            height: 22px;
            border-radius: 6px;
            background: #fff7ed;
            color: #ea580c;
            font-weight: 700;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        #legalPolicyModalBody ol > li strong {
            color: #0f172a;
            display: block;
            margin-bottom: 2px;
            font-size: 13.5px;
        }
    </style>
    <div class="modal fade" id="legalPolicyModal" tabindex="-1" aria-labelledby="legalPolicyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0" style="border-radius: 16px; box-shadow: 0 20px 50px rgba(0,0,0,0.2); max-height: 75vh;">
                <div class="modal-header border-bottom" style="padding: 16px 20px; display: flex; align-items: center; justify-content: space-between;">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 38px; height: 38px; border-radius: 10px; background: #fff7ed; color: #ea580c; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0;">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="legalPolicyModalLabel" style="color: #0f172a; font-size: 16px;">Policy</h5>
                            <div style="font-size: 12px; color: #64748b;">Fablead Developers Technolab</div>
                        </div>
                    </div>
                    <button type="button" class="ms-auto" data-bs-dismiss="modal" aria-label="Close" style="width: 32px; height: 32px; border-radius: 50%; background: #f1f5f9; border: none; outline: none; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 14px; cursor: pointer; transition: all 0.2s ease; flex-shrink: 0;" onmouseover="this.style.background='#e2e8f0'; this.style.color='#0f172a';" onmouseout="this.style.background='#f1f5f9'; this.style.color='#64748b';">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body" id="legalPolicyModalBody" style="padding: 14px 18px; color: #334155; font-size: 13px; line-height: 1.5;">
                    <div class="text-center py-4 text-muted">Loading...</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            document.querySelectorAll('.legal-policy-modal-link').forEach(function (link) {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    var url = this.getAttribute('href');
                    var title = this.getAttribute('data-policy-title') || this.textContent.trim();
                    var titleEl = document.getElementById('legalPolicyModalLabel');
                    var bodyEl = document.getElementById('legalPolicyModalBody');
                    var modalEl = document.getElementById('legalPolicyModal');

                    titleEl.textContent = title;
                    bodyEl.innerHTML = '<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2" role="status"></div>Loading...</div>';

                    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                    modal.show();

                    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(function (res) {
                            if (!res.ok) throw new Error('Failed to load');
                            return res.text();
                        })
                        .then(function (html) {
                            var doc = new DOMParser().parseFromString(html, 'text/html');
                            var card = doc.querySelector('.policy-card');
                            bodyEl.innerHTML = card ? card.innerHTML : '<p class="text-muted mb-0">No content available yet.</p>';
                        })
                        .catch(function () {
                            bodyEl.innerHTML = '<p class="text-danger mb-0">Unable to load policy content. Please try again.</p>';
                        });
                });
            });
        })();
    </script>
</body>

</html>
