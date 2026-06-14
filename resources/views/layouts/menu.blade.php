<!DOCTYPE html>
<html lang="es">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', __('menu.digital_menu'))</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @stack('styles')
    </head>

    <body class="menu-body min-h-screen bg-white">
        <div class="min-h-screen flex flex-col">
            <header class="menu-header sticky top-0 z-20 bg-white border-b border-gray-200 shadow-sm">
                <div class="max-w-3xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div
                            class="h-9 w-9 rounded-lg flex items-center justify-center bg-gradient-to-br from-orange-500 to-pink-500">
                            <span class="text-sm font-bold text-white">MM</span>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-[10px] uppercase tracking-wider text-orange-500 font-medium">@lang('menu.digital_menu')</span>
                            <span class="text-sm font-bold text-gray-900 leading-tight">
                                @yield('brand', __('caja.restaurant_name'))
                            </span>
                        </div>
                    </div>

                    @yield('header-right')
                </div>
            </header>

            <main class="flex-1 bg-gray-50">
                <div class="max-w-3xl mx-auto px-4 pb-10 pt-5">
                    @yield('content')
                </div>
            </main>
        </div>
        @stack('scripts')
    </body>

</html>
