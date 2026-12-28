<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@lang('auth.register') | @lang('common.app_name')</title>

        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('vendor/inter/files/inter-latin-400-normal.woff2') }}">
        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('vendor/fontawesome/webfonts/fa-solid-900.woff2') }}">
        <link rel="stylesheet" href="{{ asset('vendor/inter/inter.css') }}">
        <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <style>
            @media screen and (min-width: 768px) and (pointer: fine) {
                html { font-size: 87.5%; }
            }
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Source Sans Pro', sans-serif;
                height: 100vh;
                width: 100vw;
                overflow: hidden;
                position: relative;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            }

            /* Fondo con comida */
            .background-overlay {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                z-index: 0;
                overflow: hidden;
            }

            .background-overlay img {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                object-fit: cover;
                filter: brightness(0.7);
            }

            /* Header con branding */
            .header-container {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                padding: 20px;
                z-index: 10;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .brand-badge {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 12px 24px;
                border-radius: 12px;
                font-weight: 600;
                font-size: 18px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .brand-badge i {
                font-size: 20px;
            }

            /* Selector de idioma */
            .header-search {
                background: rgba(255, 255, 255, 0.2);
                border-radius: 12px;
                padding: 8px 16px;
                backdrop-filter: blur(10px);
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .language-selector {
                position: relative;
            }

            .language-dropdown {
                position: absolute;
                top: 100%;
                right: 0;
                margin-top: 8px;
                background: rgba(45, 45, 45, 0.95);
                backdrop-filter: blur(15px);
                border-radius: 12px;
                padding: 8px 0;
                min-width: 150px;
                box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
                border: 1px solid rgba(255, 255, 255, 0.1);
                display: none;
                z-index: 1000;
            }

            .language-dropdown.show {
                display: block;
            }

            .language-item {
                color: white;
                padding: 10px 20px;
                text-decoration: none;
                display: flex;
                align-items: center;
                gap: 10px;
                transition: all 0.3s ease;
                cursor: pointer;
            }

            .language-item:hover {
                background: rgba(255, 255, 255, 0.1);
            }

            .language-item.active {
                background: rgba(255, 153, 51, 0.2);
                color: #FF9933;
            }

            .language-trigger {
                color: white;
                cursor: pointer;
                display: flex;
                align-items: center;
                gap: 8px;
                font-weight: 500;
                padding: 4px 8px;
                border-radius: 8px;
                transition: all 0.3s ease;
            }

            .language-trigger:hover {
                background: rgba(255, 255, 255, 0.1);
            }

            /* Contenedor del registro */
            .login-container {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 90%;
                max-width: 450px;
                z-index: 5;
            }

            /* Formulario semi-transparente */
            .login-form {
                background: rgba(45, 45, 45, 0.85);
                backdrop-filter: blur(15px);
                border-radius: 20px;
                padding: 40px;
                box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
                border: 1px solid rgba(255, 255, 255, 0.1);
            }

            .login-title {
                color: white;
                text-align: center;
                font-size: 28px;
                font-weight: 700;
                margin-bottom: 30px;
                letter-spacing: 1px;
                text-transform: uppercase;
            }

            /* Campos de entrada */
            .input-group {
                margin-bottom: 20px;
            }

            .input-label {
                color: white;
                font-size: 14px;
                margin-bottom: 8px;
                display: block;
                font-weight: 500;
            }

            .input-field {
                width: 100%;
                padding: 14px 16px;
                border: 2px solid rgba(255, 255, 255, 0.2);
                border-radius: 12px;
                background: rgba(255, 255, 255, 0.1);
                color: white;
                font-size: 16px;
                transition: all 0.3s ease;
                backdrop-filter: blur(10px);
            }

            .input-field::placeholder {
                color: rgba(255, 255, 255, 0.5);
            }

            .input-field:focus {
                outline: none;
                border-color: #FF9933;
                background: rgba(255, 255, 255, 0.15);
                box-shadow: 0 0 0 3px rgba(255, 153, 51, 0.3);
            }

            .input-field.error {
                border-color: #ff4757;
            }

            .error-message {
                color: #ff4757;
                font-size: 13px;
                margin-top: 5px;
            }

            /* Botón de registro */
            .submit-button {
                width: 100%;
                padding: 16px;
                background: linear-gradient(135deg, #FF9933 0%, #F7931E 100%);
                color: white;
                border: none;
                border-radius: 12px;
                font-size: 18px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.3s ease;
                margin-top: 10px;
                box-shadow: 0 4px 15px rgba(255, 153, 51, 0.4);
            }

            .submit-button:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(255, 153, 51, 0.6);
                background: linear-gradient(135deg, #F7931E 0%, #FF8C00 100%);
            }

            .submit-button:active {
                transform: translateY(0);
            }

            /* Links inferiores */
            .footer-links {
                display: flex;
                justify-content: center;
                gap: 30px;
                margin-top: 25px;
                padding-top: 25px;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
            }

            .footer-link {
                color: white;
                text-decoration: none;
                font-size: 14px;
                transition: all 0.3s ease;
                opacity: 0.8;
            }

            .footer-link:hover {
                opacity: 1;
                text-decoration: underline;
            }

            /* Mensajes de error generales */
            .alert-container {
                margin-bottom: 20px;
            }

            .alert-danger {
                background: rgba(255, 71, 87, 0.2);
                border: 1px solid rgba(255, 71, 87, 0.5);
                color: white;
                padding: 12px 16px;
                border-radius: 12px;
                font-size: 14px;
            }

            .alert-success {
                background: rgba(46, 213, 115, 0.2);
                border: 1px solid rgba(46, 213, 115, 0.5);
                color: white;
                padding: 12px 16px;
                border-radius: 12px;
                font-size: 14px;
            }

            .login-link {
                text-align: center;
                margin-top: 20px;
                color: white;
                font-size: 14px;
            }

            .login-link a {
                color: #FF9933;
                text-decoration: none;
                font-weight: 600;
            }

            .login-link a:hover {
                text-decoration: underline;
            }

            /* Responsive */
            @media (max-width: 768px) {
                .login-form {
                    padding: 30px 25px;
                }

                .login-title {
                    font-size: 24px;
                }

                .header-search {
                    display: none;
                }

                .brand-badge {
                    font-size: 16px;
                    padding: 10px 18px;
                }
            }

            @media (max-width: 480px) {
                .login-container {
                    width: 95%;
                }

                .login-form {
                    padding: 25px 20px;
                }
            }
        </style>
    </head>

    <body>

        <div class="background-overlay">
            <img src="https://images.unsplash.com/photo-1555939594-58d7cb561ad1?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80"
                alt="" loading="eager" style="display: block;">
        </div>
        <div class="header-container">
            <div class="brand-badge">
                <i class="fas fa-utensils"></i>
                <span>@lang('caja.restaurant_name')</span>
            </div>
            <div class="header-search">
                <div class="language-selector">
                    <div class="language-trigger" onclick="toggleLanguageDropdown()">
                        <i class="fas fa-globe"></i>
                        <span>{{ strtoupper(app()->getLocale()) }}</span>
                        <i class="fas fa-chevron-down" style="font-size: 12px;"></i>
                    </div>
                    <div class="language-dropdown" id="languageDropdown">
                        <a href="{{ route('locale.change', 'es') }}"
                            class="language-item {{ app()->getLocale() === 'es' ? 'active' : '' }}">
                            <i class="fas fa-flag"></i>
                            @lang('common.spanish')
                        </a>
                        <a href="{{ route('locale.change', 'en') }}"
                            class="language-item {{ app()->getLocale() === 'en' ? 'active' : '' }}">
                            <i class="fas fa-flag"></i>
                            @lang('common.english')
                        </a>
                        <a href="{{ route('locale.change', 'ar') }}"
                            class="language-item {{ app()->getLocale() === 'ar' ? 'active' : '' }}">
                            <i class="fas fa-flag"></i>
                            @lang('common.arabic')
                        </a>
                        <a href="{{ route('locale.change', 'fr') }}"
                            class="language-item {{ app()->getLocale() === 'fr' ? 'active' : '' }}">
                            <i class="fas fa-flag"></i>
                            @lang('common.french')
                        </a>
                        <a href="{{ route('locale.change', 'pt') }}"
                            class="language-item {{ app()->getLocale() === 'pt' ? 'active' : '' }}">
                            <i class="fas fa-flag"></i>
                            @lang('common.portuguese')
                        </a>
                        <a href="{{ route('locale.change', 'zh') }}"
                            class="language-item {{ app()->getLocale() === 'zh' ? 'active' : '' }}">
                            <i class="fas fa-flag"></i>
                            @lang('common.chinese')
                        </a>
                    </div>
                </div>
            </div>
        </div>


        <div class="login-container">
            <div class="login-form">
                <h1 class="login-title">@lang('auth.register')</h1>

                @if (session('success'))
                    <div class="alert-container">
                        <div class="alert-success">
                            <i class="fas fa-check-circle mr-2"></i>
                            {{ session('success') }}
                        </div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert-container">
                        <div class="alert-danger">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            {{ $errors->first() }}
                        </div>
                    </div>
                @endif

                <form action="{{ route('register') }}" method="POST">
                    @csrf

                    <div class="input-group">
                        <label for="name" class="input-label">@lang('auth.name')</label>
                        <input type="text" name="name" id="name"
                            class="input-field @error('name') error @enderror" placeholder="@lang('auth.name_placeholder')"
                            value="{{ old('name') }}" required autofocus>
                        @error('name')
                            <div class="error-message">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="input-group">
                        <label for="email" class="input-label">@lang('auth.email')</label>
                        <input type="email" name="email" id="email"
                            class="input-field @error('email') error @enderror" placeholder="@lang('auth.email_placeholder')"
                            value="{{ old('email') }}" required>
                        @error('email')
                            <div class="error-message">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="input-group">
                        <label for="password" class="input-label">@lang('auth.password')</label>
                        <input type="password" name="password" id="password"
                            class="input-field @error('password') error @enderror" placeholder="@lang('auth.password_placeholder')"
                            required>
                        @error('password')
                            <div class="error-message">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="input-group">
                        <label for="password_confirmation" class="input-label">@lang('auth.password_confirmation')</label>
                        <input type="password" name="password_confirmation" id="password_confirmation"
                            class="input-field @error('password_confirmation') error @enderror"
                            placeholder="@lang('auth.password_placeholder')" required>
                        @error('password_confirmation')
                            <div class="error-message">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="submit-button">
                        @lang('auth.register_button')
                    </button>
                </form>

                <div class="login-link">
                    @lang('auth.already_have_account') <a href="{{ route('login') }}">@lang('auth.login')</a>
                </div>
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
