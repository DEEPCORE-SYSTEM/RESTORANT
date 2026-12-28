<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

    <head>
        <meta charset="utf-8">

        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>
            @hasSection('title')
                @yield('title')@else@lang('common.app_name')
            @endif | @lang('common.app_name')
        </title>
        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('vendor/inter/files/inter-latin-400-normal.woff2') }}">
        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('vendor/fontawesome/webfonts/fa-solid-900.woff2') }}">
        <link rel="stylesheet" href="{{ asset('vendor/inter/inter.css') }}">
        <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
        <link rel="stylesheet" href="{{ asset('vendor/adminlte3/adminlte.min.css') }}">
        @hasSection('usesSelect2')
            <link rel="stylesheet" href="{{ asset('vendor/select2/select2.min.css') }}">
            <link rel="stylesheet" href="{{ asset('vendor/select2/select2-bootstrap4.min.css') }}">
        @endif

        <meta name="csrf-token" content="{{ csrf_token() }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>


    <body class="hold-transition sidebar-mini layout-fixed sidebar-dark-primary">
        <div class="wrapper">

            @include('layouts.partials.header')

            @include('layouts.partials.sidebar')

            <div class="toast-container position-fixed top-0 end-0 p-3" id="toastContainer">
            </div>

            <div class="content-wrapper">
                <section class="content">
                    <div class="container-fluid">
                        @yield('content')
                    </div>
                </section>
            </div>

        </div>

        @stack('modals')

        <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
        <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
        <script src="{{ asset('vendor/adminlte3/adminlte.min.js') }}"></script>
        @hasSection('usesSelect2')
            <script src="{{ asset('vendor/select2/select2.min.js') }}"></script>
        @endif

        <style>
            input[type=number]::-webkit-inner-spin-button,
            input[type=number]::-webkit-outer-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            input[type=number] {
                -moz-appearance: textfield;
            }

            #toastContainer {
                position: fixed;
                top: 70px;
                right: 20px;
                z-index: 9999;
                max-width: 400px;
            }

            .toast-notification {
                display: flex;
                align-items: center;
                padding: 12px 16px;
                margin-bottom: 10px;
                border-radius: 4px;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
                animation: slideInRight 0.3s ease-out;
                min-width: 300px;
                max-width: 400px;
            }

            .toast-notification.hiding {
                animation: slideOutRight 0.3s ease-in forwards;
            }

            .toast-notification.success {
                background-color: #28a745;
                color: white;
            }

            .toast-notification.error {
                background-color: #dc3545;
                color: white;
            }

            .toast-notification.warning {
                background-color: #ffc107;
                color: #212529;
            }

            .toast-notification.info {
                background-color: #17a2b8;
                color: white;
            }

            .toast-icon {
                font-size: 20px;
                margin-right: 12px;
            }

            .toast-message {
                flex: 1;
                font-size: 14px;
            }

            .toast-close {
                background: none;
                border: none;
                color: inherit;
                font-size: 18px;
                cursor: pointer;
                padding: 0;
                margin-left: 12px;
                opacity: 0.8;
                transition: opacity 0.2s;
            }

            .toast-close:hover {
                opacity: 1;
            }

            @keyframes slideInRight {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }

                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }

            @keyframes slideOutRight {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }

                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
        </style>

        <script>
            function showToast(message, type = 'success') {
                const container = document.getElementById('toastContainer');
                if (!container) return;
                const toast = document.createElement('div');
                toast.className = `toast-notification ${type}`;
                const icons = {
                    success: 'fas fa-check-circle',
                    error: 'fas fa-exclamation-circle',
                    warning: 'fas fa-exclamation-triangle',
                    info: 'fas fa-info-circle'
                };
                toast.innerHTML = `
                    <i class="toast-icon ${icons[type] || icons.success}"></i>
                    <span class="toast-message">${message}</span>
                    <button class="toast-close" onclick="this.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                container.appendChild(toast);
                setTimeout(() => {
                    toast.classList.add('hiding');
                    setTimeout(() => {
                        if (toast.parentElement) toast.remove();
                    }, 300);
                }, 5000);
            }
            window.showToast = showToast;

            function showConfirmModal(message, onConfirm, onCancel = null) {
                // Esperar a que jQuery esté disponible
                function ejecutarConJQuery() {
                    if (typeof window.jQuery === 'undefined' && typeof window.$ === 'undefined') {
                        setTimeout(ejecutarConJQuery, 50);
                        return;
                    }
                    const $ = window.jQuery || window.$;

                    let modal = document.getElementById('customConfirmModal');
                    if (!modal) {
                        modal = document.createElement('div');
                        modal.id = 'customConfirmModal';
                        modal.className = 'modal fade';
                        modal.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center p-4">
                        <i class="fas fa-question-circle confirm-icon d-block"></i>
                        <h5 class="mb-3" id="confirmModalMessage"></h5>
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="button" class="btn btn-secondary" id="confirmModalCancel">
                                <i class="fas fa-times mr-1"></i> @lang('common.cancel')
                            </button>
                            <button type="button" class="btn btn-primary" id="confirmModalOk">
                                <i class="fas fa-check mr-1"></i> @lang('common.confirm')
                            </button>
                        </div>
                    </div>
                </div>
            </div>
          `;
                        document.body.appendChild(modal);
                    }
                    const messageEl = modal.querySelector('#confirmModalMessage');
                    if (messageEl) messageEl.textContent = message;
                    const oldOk = modal.querySelector('#confirmModalOk');
                    const oldCancel = modal.querySelector('#confirmModalCancel');
                    const newOk = oldOk.cloneNode(true);
                    const newCancel = oldCancel.cloneNode(true);
                    oldOk.replaceWith(newOk);
                    oldCancel.replaceWith(newCancel);
                    newOk.addEventListener('click', () => {
                        $(modal).modal('hide');
                        if (onConfirm) onConfirm();
                    });
                    newCancel.addEventListener('click', () => {
                        $(modal).modal('hide');
                        if (onCancel) onCancel();
                    });
                    $(modal).modal('show');
                }
                ejecutarConJQuery();
            }
            window.showConfirmModal = showConfirmModal;

            function customConfirm(message, onConfirm = null, onCancel = null) {
                return new Promise((resolve) => {
                    showConfirmModal(message, () => {
                        resolve(true);
                        if (onConfirm) onConfirm();
                    }, () => {
                        resolve(false);
                        if (onCancel) onCancel();
                    });
                });
            }
            window.customConfirm = customConfirm;

            function showInputModal(message, defaultValue = '', onConfirm = null, onCancel = null) {
                // Esperar a que jQuery esté disponible
                function ejecutarConJQuery() {
                    if (typeof window.jQuery === 'undefined' && typeof window.$ === 'undefined') {
                        setTimeout(ejecutarConJQuery, 50);
                        return;
                    }
                    const $ = window.jQuery || window.$;

                    let modal = document.getElementById('customInputModal');
                    if (!modal) {
                        modal = document.createElement('div');
                        modal.id = 'customInputModal';
                        modal.className = 'modal fade';
                        modal.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body p-4">
                        <h5 class="mb-3" id="inputModalMessage"></h5>
                        <div class="form-group">
                            <input type="text" class="form-control form-control-lg" id="inputModalValue" placeholder="@lang('caja.enter_amount')" autofocus>
                        </div>
                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-secondary" id="inputModalCancel">
                                <i class="fas fa-times mr-1"></i> @lang('common.cancel')
                            </button>
                            <button type="button" class="btn btn-primary" id="inputModalOk">
                                <i class="fas fa-check mr-1"></i> @lang('common.accept')
                            </button>
                        </div>
                    </div>
                </div>
            </div>
         `;
                        document.body.appendChild(modal);
                    }
                    const messageEl = modal.querySelector('#inputModalMessage');
                    const inputEl = modal.querySelector('#inputModalValue');
                    if (messageEl) messageEl.textContent = message;
                    if (inputEl) {
                        inputEl.value = defaultValue;
                        inputEl.type = 'number';
                    }
                    const oldOk = modal.querySelector('#inputModalOk');
                    const oldCancel = modal.querySelector('#inputModalCancel');
                    const newOk = oldOk.cloneNode(true);
                    const newCancel = oldCancel.cloneNode(true);
                    oldOk.replaceWith(newOk);
                    oldCancel.replaceWith(newCancel);
                    inputEl.value = defaultValue;
                    newOk.addEventListener('click', () => {
                        const value = inputEl.value.trim();
                        if (!value) {
                            if (window.showToast) window.showToast('@lang('common.please_enter_valid_quantity')', 'warning');
                            inputEl.focus();
                            return;
                        }
                        $(modal).modal('hide');
                        if (onConfirm) onConfirm(value);
                    });
                    newCancel.addEventListener('click', () => {
                        $(modal).modal('hide');
                        if (onCancel) onCancel();
                    });
                    inputEl.addEventListener('keypress', (e) => {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            newOk.click();
                        }
                    });
                    $(modal).modal('show');
                    setTimeout(() => {
                        inputEl.focus();
                        inputEl.select();
                    }, 300);
                }
                ejecutarConJQuery();
            }
            window.showInputModal = showInputModal;

            function customPrompt(message, defaultValue = '', onConfirm = null, onCancel = null) {
                return new Promise((resolve) => {
                    showInputModal(message, defaultValue, (value) => {
                        resolve(value);
                        if (onConfirm) onConfirm(value);
                    }, () => {
                        resolve(null);
                        if (onCancel) onCancel();
                    });
                });
            }
            window.customPrompt = customPrompt;

            @if (session('success'))
                showToast('{{ session('success') }}', 'success');
            @endif
            @if (session('error'))
                showToast('{{ session('error') }}', 'error');
            @endif
            @if (session('warning'))
                showToast('{{ session('warning') }}', 'warning');
            @endif
            @if (session('info'))
                showToast('{{ session('info') }}', 'info');
            @endif
            @if ($errors->any())
                @foreach ($errors->all() as $error)
                    showToast('{{ $error }}', 'error');
                @endforeach
            @endif
        </script>
        @if (auth()->check() && Route::has(['realtime.stream', 'realtime.eventos']))
            <script>
                window.CAJA_REALTIME_CONFIG = {
                    routes: {
                        realtimeStream: '{{ route('realtime.stream') }}',
                        realtimeEventos: '{{ route('realtime.eventos') }}',
                        index: '{{ route('caja.notificaciones.index') }}',
                        stream: '{{ route('caja.notificaciones.stream') }}',
                        leerTemplate: '{{ route('caja.notificaciones.leer', ['notificacion' => ':id']) }}',
                        leerTodas: '{{ route('caja.notificaciones.leer-todas') }}',
                        mesasEstado: '{{ route('caja.mesas-estado') }}',
                        cajaIndex: '{{ route('caja.index') }}',
                        pagoTemplate: '{{ route('caja.pago', ['pedido' => ':id']) }}',
                        editTemplate: '{{ route('pedidos.edit', ['pedido' => ':id']) }}'
                    },
                    permissions: {
                        verCaja: {{ auth()->user()->can('ver caja') ? 'true' : 'false' }},
                        procesarPagos: {{ auth()->user()->can('procesar pagos') ? 'true' : 'false' }},
                        verMesas: {{ auth()->user()->can('ver mesas') ? 'true' : 'false' }},
                        verCocina: {{ auth()->user()->can('ver cocina') ? 'true' : 'false' }},
                        verBarra: {{ auth()->user()->can('ver barra') ? 'true' : 'false' }}
                    },
                    lang: {
                        empty: @json(__('caja.no_recent_notifications')),
                        waitingOrders: @json(__('caja.waiting_realtime_commands')),
                        live: @json(__('caja.realtime_live')),
                        synced: @json(__('caja.realtime_synced')),
                        reconnecting: @json(__('caja.realtime_reconnecting')),
                        connecting: @json(__('caja.realtime_connecting')),
                        charge: @json(__('caja.charge_now')),
                        viewOrder: @json(__('mesas.view_order')),
                        markRead: @json(__('caja.mark_read')),
                        moreItems: @json(__('caja.more_items'))
                    }
                };
            </script>
            @vite('resources/js/caja/realtime.js')
        @endif
        @stack('scripts')

        {{ $slot ?? '' }}
    </body>

</html>
