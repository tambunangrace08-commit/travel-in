<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Travel-in') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            .login-page {
                --login-primary: #0F4C81;
                --login-accent: #F7931E;
                --login-sky: #29ABE2;
                --login-text: #1E293B;
                --login-muted: #64748B;
                --login-border: #E2E8F0;
                position: relative;
                isolation: isolate;
                min-height: 100vh;
                min-height: 100svh;
                overflow-x: hidden;
                background: transparent;
                color: var(--login-text);
                font-family: "Poppins", sans-serif;
            }

            .login-layout {
                position: relative;
                z-index: 1;
                display: flex;
                min-height: 100vh;
                min-height: 100svh;
                align-items: center;
                justify-content: center;
                padding: 32px 16px;
            }

            .login-content {
                width: 100%;
                max-width: 420px;
                margin: auto;
            }

            .login-logo {
                display: flex;
                width: fit-content;
                justify-content: center;
                margin: 0 auto;
                text-decoration: none;
            }

            .login-logo__svg {
                width: min(200px, 60vw);
                height: auto;
            }

            .login-welcome {
                margin: 8px 0 24px;
                color: #64748B;
                font-size: 0.9rem;
                text-align: center;
            }

            .login-card {
                width: 100%;
                padding: 32px;
                border: 1px solid #E2E8F0;
                border-radius: 16px;
                background: #fff;
                box-shadow: 0 10px 40px rgb(15 76 129 / 8%);
                animation: login-card-enter 0.55s cubic-bezier(0.2, 0.8, 0.2, 1) both;
            }

            .login-card__title {
                margin: 0 0 22px;
                color: #0F4C81;
                font-size: 1.35rem;
                font-weight: 700;
                line-height: 1.35;
                text-align: center;
            }

            .login-field + .login-field {
                margin-top: 18px;
            }

            .login-label {
                display: block;
                margin-bottom: 7px;
                color: #334155;
                font-size: 0.88rem;
                font-weight: 600;
            }

            .login-field__control {
                position: relative;
            }

            .login-field__icon {
                position: absolute;
                z-index: 1;
                top: 50%;
                left: 14px;
                width: 18px;
                height: 18px;
                color: #94A3B8;
                pointer-events: none;
                transform: translateY(-50%);
            }

            .login-page .login-input {
                display: block;
                width: 100%;
                height: 48px;
                margin: 0;
                padding: 0 44px;
                border: 1px solid var(--login-border);
                border-radius: 12px;
                background: #fff;
                color: var(--login-text);
                font-family: inherit;
                font-size: 0.92rem;
                transition: border-color 0.2s ease, box-shadow 0.2s ease;
            }

            .login-page .login-input::placeholder {
                color: #94A3B8;
            }

            .login-page .login-input:focus {
                border-color: var(--login-sky);
                outline: none;
                box-shadow: 0 0 0 3px rgb(41 171 226 / 16%);
            }

            .login-password-toggle {
                position: absolute;
                top: 50%;
                right: 9px;
                display: inline-flex;
                width: 34px;
                height: 34px;
                align-items: center;
                justify-content: center;
                border: 0;
                border-radius: 8px;
                background: transparent;
                color: #64748B;
                cursor: pointer;
                transform: translateY(-50%);
                transition: background-color 0.2s ease, color 0.2s ease;
            }

            .login-password-toggle:hover {
                background: #F1F7FB;
                color: #0F4C81;
            }

            .login-password-toggle:focus-visible {
                outline: 3px solid rgb(41 171 226 / 25%);
                outline-offset: 1px;
            }

            .login-options {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                margin-top: 20px;
            }

            .login-remember {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                color: #64748B;
                font-size: 0.84rem;
                white-space: nowrap;
            }

            .login-page .login-checkbox {
                width: 16px;
                height: 16px;
                margin: 0;
                border-color: #CBD5E1;
                border-radius: 4px;
                color: #0F4C81;
                accent-color: #0F4C81;
            }

            .login-page .login-checkbox:focus {
                outline: 3px solid rgb(41 171 226 / 18%);
                outline-offset: 2px;
                box-shadow: none;
            }

            .login-forgot {
                color: #0F4C81;
                font-size: 0.82rem;
                font-weight: 600;
                text-align: right;
                text-decoration: none;
            }

            .login-forgot:hover {
                text-decoration: underline;
                text-underline-offset: 3px;
            }

            .login-submit {
                display: flex;
                width: 100%;
                height: 48px;
                align-items: center;
                justify-content: center;
                margin: 22px 0 0;
                padding: 0 18px;
                border: 0;
                border-radius: 12px;
                background: linear-gradient(110deg, #0F4C81 0%, #29ABE2 100%);
                box-shadow: 0 5px 14px rgb(15 76 129 / 15%);
                color: #fff;
                cursor: pointer;
                font-family: inherit;
                font-size: 0.95rem;
                font-weight: 700;
                letter-spacing: 0;
                text-transform: none;
                transition: transform 0.25s ease, box-shadow 0.25s ease, filter 0.25s ease;
            }

            .login-submit:hover {
                filter: saturate(1.08);
                box-shadow: 0 10px 22px rgb(15 76 129 / 23%);
                transform: translateY(-2px);
            }

            .login-submit:focus-visible {
                outline: 3px solid rgb(41 171 226 / 30%);
                outline-offset: 3px;
            }

            .login-copyright {
                margin: 20px 0 0;
                color: #94A3B8;
                font-size: 0.78rem;
                text-align: center;
            }

            @keyframes login-card-enter {
                from {
                    opacity: 0;
                    transform: translateY(10px);
                }

                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            @media (max-width: 480px) {
                .login-layout {
                    padding: 24px 16px;
                }

                .login-card {
                    padding: 32px;
                }
            }

            @media (prefers-reduced-motion: reduce) {
                .login-card {
                    animation: none;
                }

                .login-page *,
                .login-page *::before,
                .login-page *::after {
                    scroll-behavior: auto !important;
                    transition-duration: 0.01ms !important;
                }
            }
        </style>
    </head>
    <body class="travel-theme login-page font-sans text-gray-900 antialiased">
        <x-page-background />

        <main class="login-layout">
            <div class="login-content">
                <a href="/" class="login-logo" aria-label="travel-in, beranda">
                    <x-application-logo class="login-logo__svg" />
                </a>
                <p class="login-welcome">Selamat datang kembali <span aria-hidden="true">👋</span></p>

                <section class="login-card">
                    {{ $slot }}
                </section>

                <p class="login-copyright">© 2026 travel-in</p>
            </div>
        </main>
    </body>
</html>
