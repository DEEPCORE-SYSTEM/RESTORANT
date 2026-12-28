@extends('layouts.app')
@section('title')
    @lang('mesas.title')
@endsection
@section('content')
    {{-- Page header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">@lang('mesas.title')</h1>
            @if ($hayCajaAbierta)
                <p class="page-subtitle">
                    <span class="badge badge-success mr-2"></span>

                </p>
            @else
                <p class="page-subtitle text-danger">
                    <i class="fas fa-exclamation-triangle mr-1"></i>@lang('mesas.cash_closed')
                </p>
            @endif
        </div>
        @can('crear mesas')
            <a href="{{ route('mesas.create') }}" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i>@lang('mesas.new_table')
            </a>
        @endcan
    </div>

    @if (!$hayCajaAbierta)
        <div class="alert alert-danger mb-4">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            <strong>@lang('mesas.cash_closed')</strong>
        </div>
    @endif


    <div class="mesas-grid">
        @forelse ($mesas as $mesa)
            <div class="mesa-card card estado-{{ $mesa->estado }}
                {{ !$hayCajaAbierta ? 'sin-caja' : '' }}
                {{ $hayCajaAbierta ? 'mesa-clickeable' : '' }}"
                data-mesa-id="{{ $mesa->id }}" data-mesa-numero="{{ $mesa->numero }}"
                data-pedido-id="{{ $mesa->pedidoActivo->id ?? '' }}" data-mesa-estado="{{ $mesa->estado }}"
                data-mesa-capacidad="{{ $mesa->capacidad }}">

                {{-- Card header: table number + state icon + context menu --}}
                <div class="card-header">
                    <div class="mesa-header-content">
                        <span class="mesa-numero">{{ $mesa->numero }}</span>
                        <span class="mesa-estado-icon">
                            @switch($mesa->estado)
                                @case('libre')
                                    <i class="fas fa-chair" title="@lang('mesas.free')"></i>
                                @break

                                @case('ocupada')
                                    <i class="fas fa-users" title="@lang('mesas.occupied')"></i>
                                @break

                                @case('en_preparacion')
                                    <i class="fas fa-fire" title="@lang('mesas.in_preparation')"></i>
                                @break

                                @case('lista')
                                    <i class="fas fa-check-circle" title="@lang('mesas.ready')"></i>
                                @break

                                @case('pagando')
                                    <i class="fas fa-dollar-sign" title="@lang('mesas.paying')"></i>
                                @break

                                @case('limpieza')
                                    <i class="fas fa-broom" title="@lang('mesas.cleaning')"></i>
                                @break
                            @endswitch
                        </span>
                    </div>
                    <div class="mesa-header-actions">
                        <span class="badge badge-{{ $mesa->badge_class }} badge-lg mesa-estado-badge">
                            {{ $mesa->estado_formateado }}
                        </span>
                        <button class="btn-context-menu" data-mesa-id="{{ $mesa->id }}" type="button">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <div class="mesa-meta">
                        <span class="mesa-meta-item">
                            <i class="fas fa-map-marker-alt"></i> {{ $mesa->ubicacion ?? 'N/A' }}
                        </span>
                        <span class="mesa-meta-item">
                            <i class="fas fa-users"></i> {{ $mesa->capacidad }} @lang('mesas.people')
                        </span>
                    </div>

                    @if (
                        $mesa->pedidoActivo &&
                            ($mesa->pedidoActivo->tiene_detalles ?? $mesa->pedidoActivo->detalles->count() > 0) &&
                            $mesa->pedidoActivo->total > 0)
                        <div class="pedido-info">
                            <div class="pedido-header">
                                <span class="pedido-id">#{{ $mesa->pedidoActivo->id }}</span>
                                <span class="pedido-total">S/. {{ number_format($mesa->pedidoActivo->total, 2) }}</span>
                            </div>
                            @php
                                $tiempoTranscurrido = (int) $mesa->pedidoActivo->created_at->diffInMinutes(now());
                                $esDemorado = $tiempoTranscurrido > 15;
                            @endphp
                            <div class="pedido-timing {{ $esDemorado ? 'demorado' : '' }}">
                                <small>{{ $tiempoTranscurrido }} min</small>
                                @if ($esDemorado)
                                    <span class="badge badge-danger badge-sm">⚠️ @lang('mesas.delayed')</span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                @if ($hayCajaAbierta && auth()->user()->can('liberar mesas'))
                    <form action="{{ route('mesas.liberar', $mesa) }}" method="POST" class="form-liberar mx-2"
                        data-action="stop-propagation" @if (!$mesa->puedeLiberarse() || $mesa->pedidoActivo->comandas_count > 0) hidden @endif>
                        @csrf
                        <input type="hidden" name="pedido_id" value="{{ $mesa->pedidoActivo?->id }}">
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            @lang('mesas.release_table')
                        </button>
                    </form>
                @endif
                <div class="card-footer">
                    @if ($hayCajaAbierta)
                        @php
                            $estadoPermite = in_array($mesa->estado, [
                                'libre',
                                'ocupada',
                                'en_preparacion',
                                'lista',
                                'pagando',
                            ]);
                        @endphp
                        @if ($estadoPermite)
                            @if ($mesa->estado === 'libre')
                                <button class="btn btn-primary btn-sm w-100 btn-open-table"
                                    data-mesa-id="{{ $mesa->id }}" type="button">
                                    <i class="fas fa-plus mr-1"></i>@lang('mesas.open_table')
                                </button>
                            @elseif ($mesa->pedidoActivo)
                                <button class="btn btn-info btn-sm w-100 btn-view-order" data-mesa-id="{{ $mesa->id }}"
                                    data-pedido-id="{{ $mesa->pedidoActivo->id }}" type="button">
                                    <i class="fas fa-eye mr-1"></i>@lang('mesas.view_order')
                                </button>
                            @endif
                        @endif
                    @endif
                </div>
            </div>
            @empty
                <div class="mesa-full-span">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle mr-2"></i>@lang('mesas.no_tables')
                    </div>
                </div>
            @endforelse
        </div>
    @endsection

    @push('modals')
        <div class="modal fade" id="modalCancelarPedido" style="display: none;" tabindex="-1" role="dialog"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">
                            <i class="fas fa-exclamation-triangle mr-2"></i>@lang('pedidos.cancel_order')
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="@lang('common.close')">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="formCancelarPedido" method="POST">
                        @csrf
                        <input type="hidden" id="cancelPedidoId" name="pedido_id">
                        <div class="modal-body">
                            <div class="alert alert-info mb-3" id="cancelAlertaEstado"></div>

                            <div class="form-group">
                                <label for="cancelTipoCancelacion">@lang('pedidos.cancel_type'):</label>
                                <div class="btn-group btn-group-toggle w-100" role="group">
                                    <label class="btn btn-outline-secondary active">
                                        <input type="radio" name="tipo_cancelacion" value="completo" checked>
                                        @lang('pedidos.cancel_complete')
                                    </label>
                                    <label class="btn btn-outline-secondary">
                                        <input type="radio" name="tipo_cancelacion" value="parcial"> @lang('pedidos.cancel_partial')
                                    </label>
                                </div>
                            </div>

                            <div id="productosParaCancelar" style="display: none;" class="mb-3">
                                <label>@lang('pedidos.select_products'):</label>
                                <div id="listadoProductos" class="product-list"></div>
                            </div>

                            <div class="form-group">
                                <label for="cancelMotivo">@lang('pedidos.cancel_reason') <span class="text-danger">*</span>:</label>
                                <select id="cancelMotivo" name="motivo" class="form-control" required>
                                    <option value="">-- @lang('common.select') --</option>
                                    <option value="error_digitacion">@lang('pedidos.reason_typing_error')</option>
                                    <option value="cliente_cancelo">@lang('pedidos.reason_client_cancelled')</option>
                                    <option value="sin_stock">@lang('pedidos.reason_no_stock')</option>
                                    <option value="mesa_duplicada">@lang('pedidos.reason_duplicate_table')</option>
                                    <option value="cortesia">@lang('pedidos.reason_courtesy')</option>
                                    <option value="otro">@lang('pedidos.reason_other')</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="cancelObservaciones">@lang('common.additional_notes'):</label>
                                <textarea id="cancelObservaciones" name="observaciones" class="form-control" rows="3"
                                    placeholder="@lang('common.optional')"></textarea>
                            </div>

                            <div class="alert alert-warning mb-0">
                                <strong>@lang('pedidos.cancel_warning'):</strong>
                                <ul class="mb-0 mt-2">
                                    <li>@lang('pedidos.cancel_will_be_audited')</li>
                                    <li>@lang('pedidos.cancel_updates_table_state')</li>
                                    <li id="cancelWarningKitchen" style="display: none;">@lang('pedidos.cancel_notifies_kitchen')</li>
                                </ul>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">@lang('common.close')</button>
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-trash mr-1"></i>@lang('pedidos.confirm_cancel')
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endpush

    @push('styles')
        <style>
            .mesas-grid {
                display: grid !important;
                grid-template-columns: repeat(auto-fill, minmax(11rem, 11.5rem)) !important;
                gap: var(--sp-3, 0.75rem) !important;
                align-items: start !important;
            }

            @media (max-width: 575px) {
                .mesas-grid {
                    grid-template-columns: repeat(auto-fill, minmax(8.5rem, 10rem)) !important;
                    justify-content: center !important;
                }
            }

            .mesas-grid .mesa-card,
            .mesa-card {
                width: 100% !important;
                max-width: 11.5rem !important;
                height: 13rem !important;
                max-height: 13rem !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: space-between !important;
                border-radius: var(--r-md, 0.5rem) !important;
                box-shadow: var(--shadow-sm, 0 1px 2px rgba(0, 0, 0, 0.05)) !important;
                border: 1px solid var(--c-border, #e2e8f0) !important;
                background-color: #ffffff !important;
                overflow: hidden !important;
                margin: 0 !important;
            }

            .mesa-card .card-header {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                padding: 0.35rem 0.5rem !important;
                border-bottom: 1px solid var(--c-border, #e2e8f0) !important;
                min-height: 34px !important;
                max-height: 36px !important;
                flex: 0 0 auto !important;
            }

            .mesa-header-content {
                display: flex;
                align-items: center;
                gap: 0.35rem;
                overflow: hidden;
            }

            .mesa-numero {
                font-size: 1.15rem;
                font-weight: 800;
                line-height: 1;
                color: var(--c-ink, #0f172a);
                letter-spacing: -0.02em;
            }

            .mesa-estado-icon {
                font-size: 0.85rem;
                color: var(--c-muted, #64748b);
            }

            .mesa-header-actions {
                display: flex;
                align-items: center;
                gap: 0.25rem;
                flex-shrink: 0;
            }

            .mesa-estado-badge {
                font-size: 0.6rem !important;
                font-weight: 700 !important;
                padding: 0.15rem 0.35rem !important;
                line-height: 1.2 !important;
                border-radius: var(--r-sm, 0.25rem) !important;
            }

            .btn-context-menu {
                background: none;
                border: none;
                color: var(--c-muted, #64748b);
                cursor: pointer;
                padding: 0.15rem 0.25rem;
                font-size: 0.85rem;
                line-height: 1;
                border-radius: var(--r-sm, 0.25rem);
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .mesa-card .card-body {
                padding: 0.35rem 0.5rem !important;
                flex: 1 1 auto !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: flex-start !important;
                overflow: hidden !important;
            }

            .mesa-meta {
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
                align-items: center;
                gap: 0.25rem;
                font-size: 0.7rem;
                color: var(--c-muted, #64748b);
                line-height: 1.2;
            }

            .mesa-meta-item {
                display: inline-flex;
                align-items: center;
                gap: 0.25rem;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .mesa-meta-item i {
                font-size: 0.68rem;
                width: 0.8rem;
                text-align: center;
            }

            .pedido-info {
                background-color: var(--c-primary-subtle, #ffedd5);
                border-left: 2px solid var(--c-primary, #c2410c);
                border-radius: var(--r-sm, 0.25rem);
                padding: 0.2rem 0.35rem;
                margin-top: 0.25rem;
            }

            .pedido-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                font-size: 0.72rem;
                line-height: 1.2;
            }

            .pedido-id {
                font-size: 0.68rem;
                color: var(--c-muted, #64748b);
            }

            .pedido-total {
                font-weight: 700;
                color: var(--c-primary, #c2410c);
                font-size: 0.78rem;
            }

            .pedido-timing {
                font-size: 0.65rem;
                color: var(--c-muted, #64748b);
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.25rem;
                margin-top: 0.1rem;
            }

            .pedido-timing.demorado {
                color: var(--c-error, #dc2626);
                font-weight: 600;
            }

            .mesa-card .card-footer {
                padding: 0.3rem 0.5rem !important;
                border-top: 1px solid var(--c-border, #e2e8f0) !important;
                background-color: #fafafa !important;
                min-height: 34px !important;
                max-height: 36px !important;
                flex: 0 0 auto !important;
                display: flex !important;
                align-items: center !important;
            }

            .mesa-card .card-footer .btn {
                font-size: 0.72rem !important;
                padding: 0.2rem 0.4rem !important;
                height: 26px !important;
                min-height: 26px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                line-height: 1 !important;
                border-radius: var(--r-sm, 0.25rem) !important;
            }

            .context-menu {
                background: #ffffff;
                border: 1px solid var(--c-border, #e2e8f0);
                border-radius: var(--r-md, 0.5rem);
                box-shadow: var(--shadow-lg, 0 10px 15px -3px rgba(0, 0, 0, 0.1));
                min-width: 170px;
                z-index: 1060;
                padding: 0.35rem 0;
            }

            .context-menu-item {
                padding: 0.5rem 0.85rem;
                display: flex;
                align-items: center;
                gap: 0.5rem;
                cursor: pointer;
                border: none;
                background: none;
                width: 100%;
                text-align: left;
                font-size: 0.82rem;
                color: var(--c-ink, #0f172a);
            }

            .context-menu-item:hover {
                background-color: var(--c-surface, #f8fafc);
            }

            .context-menu-item.danger {
                color: var(--c-error, #dc2626);
            }

            .context-menu-divider {
                height: 1px;
                background-color: var(--c-border, #e2e8f0);
                margin: 0.35rem 0;
            }

            .product-list {
                border: 1px solid var(--c-border, #e2e8f0);
                border-radius: var(--r-md, 0.5rem);
                max-height: 200px;
                overflow-y: auto;
                padding: 0.5rem;
            }

            .product-item {
                display: flex;
                align-items: center;
                padding: 0.35rem 0.5rem;
                border-radius: var(--r-sm, 0.25rem);
                margin-bottom: 0.25rem;
                font-size: 0.85rem;
            }

            .product-item label {
                margin: 0;
                flex: 1;
                cursor: pointer;
            }

            .product-item-price {
                font-weight: 600;
                color: var(--c-primary, #c2410c);
                margin-left: auto;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
        <script>
            (function() {
                const baseUrl = '{{ rtrim(url('/'), '/') }}';
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const pedidosEditRouteTemplate = '{{ route('pedidos.edit', ['pedido' => ':id']) }}';
                const mesasAbrirRouteTemplate = '{{ route('mesas.abrir', ['mesa' => ':id']) }}';
                const mesaEstadoEndpoint = (id) => `${baseUrl}/mesas/${id}/estado`;
                const pedidosCancelarEndpoint = `${baseUrl}/pedidos`;
                let contextMenuOpen = null;
                let navegando = false;
                window.addEventListener('pageshow', (event) => {
                    if (event.persisted) navegando = false;
                });

                function confirmFormSubmission(form, options = {}) {
                    const {
                        title,
                        text,
                        confirmButtonText = @json(__('common.yes_button')),
                        cancelButtonText = @json(__('caja.cancel')),
                        onConfirm
                    } = options;
                    form.addEventListener('submit', function(ev) {
                        ev.preventDefault();
                        ev.stopPropagation();
                        const pedidoId = form.elements.pedido_id?.value;
                        Swal.fire({
                            title: title || @json(__('common.are_you_sure')),
                            text: text || @json(__('common.cannot_undo_action')),
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText,
                            cancelButtonText
                        }).then(result => {
                            if (result.isConfirmed && pedidoId === form.elements.pedido_id?.value) {
                                onConfirm ? onConfirm() : form.submit();
                            }
                        });
                    });
                }
                document.querySelectorAll('.form-eliminar').forEach(form => {
                    confirmFormSubmission(form, {
                        title: @json(__('caja.delete_table_confirm')),
                        text: @json(__('caja.delete_table_warning')),
                        confirmButtonText: @json(__('caja.yes_delete')),
                        onConfirm: () => form.submit()
                    });
                });
                document.querySelectorAll('.form-liberar').forEach(form => {
                    confirmFormSubmission(form, {
                        title: @json(__('mesas.do_you_want_to_release_table_without_order')),
                        text: @json(__('mesas.order_will_be_cancelled')),
                        confirmButtonText: @json(__('mesas.yes_release')),
                        onConfirm: () => form.submit()
                    });
                });

                function abrirOEditarMesa(mesaId, pedidoId) {
                    if (!mesaId || navegando || !hayCajaAbiertaInicial) return;
                    navegando = true;
                    if (pedidoId && pedidoId !== 'null' && pedidoId !== '') {
                        window.location.href = pedidosEditRouteTemplate.replace(':id', pedidoId);
                        return;
                    }
                    const url = mesasAbrirRouteTemplate.replace(':id', mesaId);
                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({})
                    }).then(async response => {
                        if (response.redirected) {
                            window.location.href = response.url;
                            return;
                        }
                        const data = await response.json().catch(() => null);
                        if (data && data.success && data.pedido_id) {
                            window.location.href = pedidosEditRouteTemplate.replace(':id', data.pedido_id);
                        } else {
                            navegando = false;
                            Swal.fire(@json(__('common.error')), data?.error ||
                                @json(__('caja.could_not_open_table')), 'error');
                        }
                    }).catch(err => {
                        navegando = false;
                        console.error(err);
                        Swal.fire(@json(__('common.error')), @json(__('caja.could_not_open_table')), 'error');
                    });
                }
                const estadoIconos = {
                    libre: '<i class="fas fa-chair" title="@lang('mesas.free')"></i>',
                    ocupada: '<i class="fas fa-users" title="@lang('mesas.occupied')"></i>',
                    en_preparacion: '<i class="fas fa-fire" title="@lang('mesas.in_preparation')"></i>',
                    lista: '<i class="fas fa-check-circle" title="@lang('mesas.ready')"></i>',
                    pagando: '<i class="fas fa-dollar-sign" title="@lang('mesas.paying')"></i>',
                    limpieza: '<i class="fas fa-broom" title="@lang('mesas.cleaning')"></i>'
                };
                const hayCajaAbiertaInicial = {{ $hayCajaAbierta ? 'true' : 'false' }};

                function aplicarSnapshotMesaSalon(mesa, flash = false) {
                    if (!mesa || !mesa.id) return;
                    const mesaCard = document.querySelector(`.mesa-card[data-mesa-id="${mesa.id}"]`);
                    if (!mesaCard) return;

                    const estadoBadge = mesaCard.querySelector('.mesa-estado-badge') || mesaCard.querySelector('.badge');
                    if (estadoBadge) {
                        estadoBadge.textContent = mesa.estado_formateado;
                        estadoBadge.className = `badge badge-${mesa.badge_class} badge-lg mesa-estado-badge`;
                    }

                    const iconEl = mesaCard.querySelector('.mesa-estado-icon');
                    if (iconEl && estadoIconos[mesa.estado]) {
                        iconEl.innerHTML = estadoIconos[mesa.estado];
                    }

                    mesaCard.setAttribute('data-mesa-estado', mesa.estado);
                    const baseClasses = Array.from(mesaCard.classList)
                        .filter(c => !c.startsWith('estado-'))
                        .join(' ');
                    mesaCard.className = `${baseClasses} estado-${mesa.estado}`;

                    const pedidoInfo = mesaCard.querySelector('.pedido-info');
                    const pedido = mesa.pedido_activo;
                    const releaseForm = mesaCard.querySelector('.form-liberar');
                    if (releaseForm) {
                        releaseForm.hidden = pedido?.estado !== 'borrador' || pedido.comandas_count > 0;
                        releaseForm.elements.pedido_id.value = pedido?.id ?? '';
                    }
                    const tienePedido = pedido && parseFloat(pedido.total || 0) > 0;

                    if (tienePedido) {
                        const html = `
                        <div class="pedido-header">
                            <span class="pedido-id">#${Number(pedido.id)}</span>
                            <span class="pedido-total">S/. ${parseFloat(pedido.total).toFixed(2)}</span>
                        </div>
                    `;
                        if (!pedidoInfo) {
                            const cardBody = mesaCard.querySelector('.card-body');
                            const div = document.createElement('div');
                            div.className = 'pedido-info';
                            div.innerHTML = html;
                            cardBody.appendChild(div);
                        } else {
                            pedidoInfo.innerHTML = html;
                        }
                    } else if (pedidoInfo) {
                        pedidoInfo.remove();
                    }

                    if (pedido && pedido.id) {
                        mesaCard.setAttribute('data-pedido-id', pedido.id);
                    } else {
                        mesaCard.removeAttribute('data-pedido-id');
                    }

                    const cardFooter = mesaCard.querySelector('.card-footer');
                    if (cardFooter && hayCajaAbiertaInicial) {
                        if (mesa.estado === 'libre') {
                            cardFooter.innerHTML = `
                            <button class="btn btn-primary btn-sm w-100 btn-open-table"
                                data-mesa-id="${Number(mesa.id)}" type="button">
                                <i class="fas fa-plus mr-1"></i>@lang('mesas.open_table')
                            </button>
                        `;
                        } else if (pedido && pedido.id) {
                            cardFooter.innerHTML = `
                            <button class="btn btn-info btn-sm w-100 btn-view-order"
                                data-mesa-id="${Number(mesa.id)}" data-pedido-id="${Number(pedido.id)}" type="button">
                                <i class="fas fa-eye mr-1"></i>@lang('mesas.view_order')
                            </button>
                        `;
                        } else {
                            cardFooter.innerHTML = '';
                        }
                    }

                    if (flash) {
                        mesaCard.classList.remove('mesa-actualizada-flash');
                        void mesaCard.offsetWidth;
                        mesaCard.classList.add('mesa-actualizada-flash');
                        setTimeout(() => mesaCard.classList.remove('mesa-actualizada-flash'), 1400);
                    }
                }

                async function actualizarMesa(mesaId, flash = false) {
                    try {
                        const res = await fetch(mesaEstadoEndpoint(mesaId), {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (!data || !data.mesa) return;
                        aplicarSnapshotMesaSalon(data.mesa, flash);
                    } catch (err) {
                        console.error(@json(__('caja.error_updating_table')), mesaId, err);
                    }
                }

                // Sincronización en vivo desde el bus global SSE/Echo
                window.addEventListener('app:realtime', (customEvent) => {
                    const evento = customEvent.detail?.evento;
                    if (!evento) return;

                    if (evento.tipo === 'caja_abierta' || evento.tipo === 'caja_cerrada') {
                        if (navegando || (evento.tipo === 'caja_abierta') === hayCajaAbiertaInicial) return;
                        navegando = true;
                        window.location.reload();
                        return;
                    }

                    const payload = evento.payload || {};
                    if (Array.isArray(payload.mesas_afectadas) && payload.mesas_afectadas.length > 0) {
                        payload.mesas_afectadas.forEach(m => aplicarSnapshotMesaSalon(m, true));
                    } else if (payload.mesa) {
                        aplicarSnapshotMesaSalon(payload.mesa, true);
                    } else if (evento.mesa_id) {
                        actualizarMesa(evento.mesa_id, true);
                    }
                });

                // Respaldo suave cada 20s si el usuario vuelve de una desconexión
                let actualizacionIndex = 0;
                const BATCH_SIZE = 3;
                const INTERVAL_MS = 20000;
                setInterval(() => {
                    if (document.hidden) return;
                    const mesas = Array.from(document.querySelectorAll('.mesa-card[data-mesa-id]'));
                    if (mesas.length === 0) return;
                    for (let i = 0; i < Math.min(BATCH_SIZE, mesas.length); i++) {
                        const idx = (actualizacionIndex + i) % mesas.length;
                        const mesaCard = mesas[idx];
                        const mesaId = mesaCard.getAttribute('data-mesa-id');
                        if (mesaId) actualizarMesa(mesaId);
                    }
                    actualizacionIndex = (actualizacionIndex + BATCH_SIZE) % Math.max(1, mesas.length);
                }, INTERVAL_MS);
                // Menú contextual
                function abrirContextMenu(event, mesaId) {
                    event.preventDefault();
                    event.stopPropagation();

                    const mesa = document.querySelector(`.mesa-card[data-mesa-id="${mesaId}"]`);
                    if (!mesa) return;

                    // Cerrar menú anterior
                    if (contextMenuOpen) contextMenuOpen.remove();

                    const estado = mesa.getAttribute('data-mesa-estado');
                    const pedidoId = mesa.getAttribute('data-pedido-id');
                    const tienePedido = pedidoId && pedidoId !== '';

                    const menu = document.createElement('div');
                    menu.dataset.mesaId = mesaId;
                    menu.className = 'context-menu';

                    const items = [];

                    // Operación
                    if (estado === 'libre') {
                        items.push(`<button class="context-menu-item btn-open-table" data-mesa-id="${mesaId}">
                        <i class="fas fa-plus"></i> @lang('mesas.open_table')
                    </button>`);
                    } else if (tienePedido) {
                        items.push(`<button class="context-menu-item btn-view-order" data-pedido-id="${pedidoId}">
                        <i class="fas fa-eye"></i> @lang('mesas.view_order')
                    </button>`);

                        if (estado === 'pagando') {
                            items.push(`<button class="context-menu-item btn-cobrar" data-pedido-id="${pedidoId}">
                            <i class="fas fa-dollar-sign"></i> @lang('mesas.pay')
                        </button>`);
                        }
                    }

                    if (tienePedido && ['en_preparacion', 'lista', 'pagando'].includes(estado)) {
                        items.push(`<div class="context-menu-divider"></div>`);
                        items.push(`<button class="context-menu-item danger btn-cancel-order" data-pedido-id="${pedidoId}">
                        <i class="fas fa-trash"></i> @lang('pedidos.cancel_order')
                    </button>`);
                    }

                    menu.innerHTML = items.join('');
                    document.body.appendChild(menu);
                    contextMenuOpen = menu;

                    const rect = event.target.closest('.btn-context-menu').getBoundingClientRect();
                    menu.style.position = 'fixed';
                    menu.style.top = (rect.bottom + 5) + 'px';
                    menu.style.left = (rect.left - 150) + 'px';

                }

                function abrirModalCancelacion(pedidoId) {
                    $('#cancelPedidoId').val(pedidoId);
                    $('#modalCancelarPedido').modal('show');
                    cargarProductosPedido(pedidoId);
                }

                function cargarProductosPedido(pedidoId) {
                    fetch(`${baseUrl}/pedidos/${pedidoId}/detalles-productos`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success && data.productos) {
                                const listado = document.getElementById('listadoProductos');
                                listado.innerHTML = data.productos.map((p, idx) => `
                            <div class="product-item">
                                <input type="checkbox" id="prod_${p.id}" name="productos[]" value="${p.id}">
                                <label for="prod_${p.id}">${p.nombre} (x${p.cantidad})</label>
                                <span class="product-item-price">S/. ${p.subtotal}</span>
                            </div>
                        `).join('');
                            }
                        })
                        .catch(e => console.error('Error cargando productos:', e));
                }

                // Manejadores de eventos
                document.addEventListener('click', function(e) {
                    const menu = e.target.closest('.context-menu');
                    if (contextMenuOpen && !menu) {
                        contextMenuOpen.remove();
                        contextMenuOpen = null;
                    }
                    if (e.target.closest('[data-action="stop-propagation"]') || navegando) return;

                    const card = e.target.closest('.mesa-clickeable');
                    if (e.target.closest('.btn-context-menu')) {
                        if (card) abrirContextMenu(e, card.dataset.mesaId);
                        return;
                    }

                    if (menu) {
                        const item = e.target.closest('.context-menu-item');
                        if (!item) return;
                        menu.remove();
                        contextMenuOpen = null;
                        if (item.classList.contains('btn-cancel-order')) {
                            abrirModalCancelacion(item.dataset.pedidoId);
                        } else {
                            abrirOEditarMesa(menu.dataset.mesaId, item.dataset.pedidoId);
                        }
                        return;
                    }

                    if (card) abrirOEditarMesa(card.dataset.mesaId, card.dataset.pedidoId);
                });

                // Formulario de cancelación
                document.getElementById('formCancelarPedido').addEventListener('change', function(e) {
                    if (e.target.name === 'tipo_cancelacion') {
                        document.getElementById('productosParaCancelar').style.display =
                            e.target.value === 'parcial' ? 'block' : 'none';
                    }
                });

                document.getElementById('formCancelarPedido').addEventListener('submit', function(e) {
                    e.preventDefault();

                    const pedidoId = $('#cancelPedidoId').val();
                    const tipo = $('input[name="tipo_cancelacion"]:checked').val();
                    const motivo = $('#cancelMotivo').val();
                    const observaciones = $('#cancelObservaciones').val();
                    const productos = tipo === 'parcial' ?
                        Array.from(document.querySelectorAll('#listadoProductos input:checked')).map(cb => cb
                            .value) : [];

                    fetch(`${baseUrl}/pedidos/${pedidoId}/cancelar`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                tipo_cancelacion: tipo,
                                motivo: motivo,
                                observaciones: observaciones,
                                productos: productos
                            })
                        })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: '@lang('common.success')',
                                    text: data.message || '@lang('pedidos.order_cancelled')',
                                    timer: 2000
                                }).then(() => {
                                    $('#modalCancelarPedido').modal('hide');
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: '@lang('common.error')',
                                    text: data.message || '@lang('common.error_occurred')'
                                });
                            }
                        })
                        .catch(err => {
                            console.error('Error:', err);
                            Swal.fire('@lang('common.error')', '@lang('common.error_occurred')', 'error');
                        });
                });

                if (typeof BroadcastChannel !== 'undefined') {
                    try {
                        const channel = new BroadcastChannel('mesas-update');
                        channel.addEventListener('message', function(event) {
                            if (event.data && event.data.mesa_id) {
                                actualizarMesa(event.data.mesa_id).then(() => {
                                    const mesaCard = document.querySelector(
                                        `[data-mesa-id="${event.data.mesa_id}"]`);
                                    if (mesaCard && event.data.flash) {
                                        mesaCard.classList.add('mesa-flash');
                                        setTimeout(() => mesaCard.classList.remove('mesa-flash'), 1200);
                                    }
                                });
                            }
                        });
                    } catch (e) {
                        console.warn(@json(__('caja.broadcast_channel_not_available')), e);
                    }
                }
            })();
        </script>
    @endpush
