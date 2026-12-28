<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@lang('auth.login') | @lang('common.app_name')</title>

        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('vendor/inter/files/inter-latin-400-normal.woff2') }}">
        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('vendor/fontawesome/webfonts/fa-solid-900.woff2') }}">
        <link rel="stylesheet" href="{{ asset('vendor/inter/inter.css') }}">
        <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <style>
            @media screen and (min-width: 768px) and (pointer: fine) {
                html { font-size: 87.5%; }
            }
            :root {
                --c-primary:       oklch(0.50 0.195 352);
                --c-primary-hover: oklch(0.44 0.190 352);
                --c-sidebar:       oklch(0.12 0.028 352);
                --c-accent:        oklch(0.78 0.130 68);
                --c-ink:           oklch(0.14 0.018 352);
                --r-md: 10px;
                --r-lg: 14px;
                --ease-out: cubic-bezier(0.16, 1, 0.3, 1);
            }

            *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

            body {
                font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
                height: 100vh;
                width: 100vw;
                overflow: hidden;
                position: relative;
                background: var(--c-sidebar);
                -webkit-font-smoothing: antialiased;
            }

            /* Background image */
            .bg-layer {
                position: absolute;
                inset: 0;
                z-index: 0;
            }

            .bg-layer img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
                /* Warm dark overlay with brand hue */
                filter: brightness(0.38) saturate(0.7);
            }

            /* Top bar */
            .topbar {
                position: absolute;
                top: 0; left: 0; right: 0;
                padding: 1.1rem 1.5rem;
                z-index: 10;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .brand-mark {
                display: flex;
                align-items: center;
                gap: .6rem;
                color: white;
                font-weight: 800;
                font-size: 1.1rem;
                letter-spacing: -0.02em;
            }

            .brand-mark .icon-wrap {
                width: 36px; height: 36px;
                background-color: var(--c-primary);
                border-radius: var(--r-md);
                display: flex; align-items: center; justify-content: center;
                font-size: .9rem;
            }

            /* Language selector */
            .language-selector { position: relative; }

            .language-trigger {
                color: rgba(255,255,255,.8);
                cursor: pointer;
                display: flex; align-items: center; gap: .5rem;
                font-size: .85rem; font-weight: 600;
                padding: .45rem .8rem;
                border-radius: var(--r-md);
                background: rgba(255,255,255,.1);
                transition: background 120ms;
                border: none;
                outline: none;
            }

            .language-trigger:hover { background: rgba(255,255,255,.18); color: white; }

            .language-dropdown {
                position: absolute; top: calc(100% + 8px); right: 0;
                background: oklch(0.16 0.020 352);
                border: 1px solid rgba(255,255,255,.1);
                border-radius: var(--r-lg);
                padding: .4rem;
                min-width: 160px;
                box-shadow: 0 8px 28px rgba(0,0,0,.4);
                display: none; z-index: 1000;
            }

            .language-dropdown.show { display: block; }

            .language-item {
                color: rgba(255,255,255,.75);
                padding: .55rem .9rem;
                text-decoration: none;
                display: flex; align-items: center; gap: .6rem;
                font-size: .85rem; font-weight: 500;
                border-radius: 8px;
                transition: background 100ms, color 100ms;
            }

            .language-item:hover { background: rgba(255,255,255,.1); color: white; }
            .language-item.active { color: var(--c-accent); font-weight: 700; }

            /* Login card */
            .login-wrap {
                position: absolute;
                top: 50%; left: 50%;
                transform: translate(-50%, -50%);
                width: 90%; max-width: 420px;
                z-index: 5;
            }

            .login-card {
                background: white;
                border-radius: var(--r-lg);
                padding: 2.5rem 2.25rem;
                box-shadow: 0 24px 64px rgba(0,0,0,.45);
            }

            .login-logo {
                width: 52px; height: 52px;
                background-color: var(--c-primary);
                border-radius: var(--r-lg);
                display: flex; align-items: center; justify-content: center;
                margin: 0 auto 1.25rem;
                font-size: 1.4rem; color: white;
            }

            .login-title {
                text-align: center;
                font-size: 1.4rem;
                font-weight: 800;
                color: var(--c-ink);
                letter-spacing: -0.025em;
                margin-bottom: .35rem;
                text-wrap: balance;
            }

            .login-subtitle {
                text-align: center;
                font-size: .85rem;
                color: oklch(0.50 0.009 352);
                margin-bottom: 1.75rem;
            }

            /* Fields */
            .field-group { margin-bottom: 1.1rem; }

            .field-label {
                display: block;
                font-size: .82rem; font-weight: 600;
                color: var(--c-ink);
                margin-bottom: .35rem;
            }

            .field-input {
                width: 100%;
                padding: .65rem .9rem;
                border: 1.5px solid oklch(0.88 0.010 352);
                border-radius: var(--r-md);
                background: white;
                color: var(--c-ink);
                font-family: inherit; font-size: .95rem;
                transition: border-color 120ms, box-shadow 120ms;
                min-height: 44px;
            }

            .field-input::placeholder { color: oklch(0.65 0.007 352); }

            .field-input:focus {
                outline: none;
                border-color: var(--c-primary);
                box-shadow: 0 0 0 3px oklch(0.50 0.195 352 / .14);
            }

            .field-input.error { border-color: oklch(0.50 0.195 352); }

            .field-error {
                color: var(--c-primary);
                font-size: .78rem; font-weight: 500;
                margin-top: .3rem;
            }

            /* Submit button */
            .btn-login {
                width: 100%;
                padding: .8rem 1rem;
                background-color: var(--c-primary);
                color: white;
                border: none; border-radius: var(--r-md);
                font-family: inherit; font-size: 1rem; font-weight: 700;
                cursor: pointer; margin-top: .5rem;
                transition: background-color 120ms var(--ease-out),
                            transform 80ms var(--ease-out),
                            box-shadow 120ms var(--ease-out);
                min-height: 48px;
            }

            .btn-login:hover {
                background-color: var(--c-primary-hover);
                box-shadow: 0 4px 14px oklch(0.50 0.195 352 / .4);
                transform: translateY(-1px);
            }

            .btn-login:active { transform: translateY(0); }

            /* Error alert */
            .login-alert {
                background: oklch(0.94 0.045 352);
                color: oklch(0.35 0.18 352);
                border-radius: var(--r-md);
                padding: .75rem 1rem;
                font-size: .85rem; font-weight: 500;
                margin-bottom: 1.25rem;
                display: flex; align-items: center; gap: .6rem;
            }

            /* Register link */
            .login-footer {
                text-align: center;
                margin-top: 1.25rem;
                font-size: .82rem;
                color: oklch(0.50 0.009 352);
            }

            .login-footer a {
                color: var(--c-primary); font-weight: 700;
                text-decoration: none;
            }

            .login-footer a:hover { text-decoration: underline; }

            /* Responsive */
            @media (max-width: 480px) {
                .login-card { padding: 2rem 1.5rem; }
                .login-title { font-size: 1.2rem; }
            }

            @media (prefers-reduced-motion: reduce) {
                *, *::before, *::after { transition-duration: .01ms !important; }
            }
        </style>
    </head>

    <body>

        <div class="bg-layer">
            <img src="https://images.unsplash.com/photo-1555939594-58d7cb561ad1?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80"
                alt="" loading="eager">
        </div>

        <div class="topbar">
            <div class="brand-mark">
                <div class="icon-wrap"><i class="fas fa-pizza-slice"></i></div>
                <span>@lang('caja.restaurant_name')</span>
            </div>
            <div class="language-selector">
                <button class="language-trigger" onclick="toggleLanguageDropdown()" type="button"
                    aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-globe"></i>
                    <span>{{ strtoupper(app()->getLocale()) }}</span>
                    <i class="fas fa-chevron-down" style="font-size:.7rem"></i>
                </button>
                <div class="language-dropdown" id="languageDropdown" role="menu">
                    <a href="{{ route('locale.change', 'es') }}" class="language-item {{ app()->getLocale() === 'es' ? 'active' : '' }}">
                        <i class="fas fa-flag"></i> @lang('common.spanish')
                    </a>
                    <a href="{{ route('locale.change', 'en') }}" class="language-item {{ app()->getLocale() === 'en' ? 'active' : '' }}">
                        <i class="fas fa-flag"></i> @lang('common.english')
                    </a>
                    <a href="{{ route('locale.change', 'ar') }}" class="language-item {{ app()->getLocale() === 'ar' ? 'active' : '' }}">
                        <i class="fas fa-flag"></i> @lang('common.arabic')
                    </a>
                    <a href="{{ route('locale.change', 'fr') }}" class="language-item {{ app()->getLocale() === 'fr' ? 'active' : '' }}">
                        <i class="fas fa-flag"></i> @lang('common.french')
                    </a>
                    <a href="{{ route('locale.change', 'pt') }}" class="language-item {{ app()->getLocale() === 'pt' ? 'active' : '' }}">
                        <i class="fas fa-flag"></i> @lang('common.portuguese')
                    </a>
                    <a href="{{ route('locale.change', 'zh') }}" class="language-item {{ app()->getLocale() === 'zh' ? 'active' : '' }}">
                        <i class="fas fa-flag"></i> @lang('common.chinese')
                    </a>
                </div>
            </div>
        </div>

        <div class="login-wrap">
            <div class="login-card">
                <div class="login-logo"><i class="fas fa-pizza-slice"></i></div>
                <h1 class="login-title">@lang('auth.login')</h1>
                <p class="login-subtitle">@lang('caja.restaurant_name')</p>

                @if ($errors->any())
                    <div class="login-alert">
                        <i class="fas fa-exclamation-circle"></i>
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST">
                    @csrf

                    <div class="field-group">
                        <label for="email" class="field-label">@lang('auth.user')</label>
                        <input type="email" name="email" id="email"
                            class="field-input @error('email') error @enderror"
                            placeholder="@lang('auth.email_placeholder')"
                            value="{{ old('email') }}" required autofocus>
                        @error('email')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field-group">
                        <label for="password" class="field-label">@lang('auth.password')</label>
                        <input type="password" name="password" id="password"
                            class="field-input @error('password') error @enderror"
                            placeholder="@lang('auth.password_placeholder')" required>
                        @error('password')
                            <div class="field-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn-login">
                        @lang('auth.access')
                    </button>
                </form>

                @if (isset($mostrarRegistro) && $mostrarRegistro)
                    <div class="login-footer">
                        @lang('auth.dont_have_account')
                        <a href="{{ route('register') }}">@lang('auth.register')</a>
                    </div>
                @endif
            </div>
        </div>

        <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
        <script>
            function toggleLanguageDropdown() {
                document.getElementById('languageDropdown').classList.toggle('show');
            }

            // Cerrar dropdown al hacer clic fuera
            document.addEventListener('click', function(event) {
                const selector = document.querySelector('.language-selector');
                const dropdown = document.getElementById('languageDropdown');
                if (!selector.contains(event.target)) {
                    dropdown.classList.remove('show');
                }
            });
        </script>
    </body>

</html>
