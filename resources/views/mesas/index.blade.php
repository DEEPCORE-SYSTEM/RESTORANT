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
                    <span class="badge badge-success mr-2"><i class="fas fa-circle badge-dot"></i> @lang('mesas.cash_open')</span>
                    @lang('mesas.tap_to_open_order')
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
            <div class="mesa-card card h-100 estado-{{ $mesa->estado }}
                {{ !$hayCajaAbierta ? 'sin-caja' : '' }}
                {{ $hayCajaAbierta ? 'mesa-clickeable' : '' }}"
                data-mesa-id="{{ $mesa->id }}"
                data-mesa-numero="{{ $mesa->numero }}"
                data-pedido-id="{{ $mesa->pedidoActivo->id ?? '' }}"
                data-mesa-estado="{{ $mesa->estado }}"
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
                        <div class="pedido-info mt-3">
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

                <div class="card-footer">
                    @if ($hayCajaAbierta)
                        @php
                            $estadoPermite = in_array($mesa->estado, ['libre', 'ocupada', 'en_preparacion', 'lista', 'pagando']);
                        @endphp
                        @if ($estadoPermite)
                            @if ($mesa->estado === 'libre')
                                <button class="btn btn-primary btn-sm w-100 btn-open-table"
                                    data-mesa-id="{{ $mesa->id }}" type="button">
                                    <i class="fas fa-plus mr-1"></i>@lang('mesas.open_table')
                                </button>
                            @elseif ($mesa->pedidoActivo)
                                <button class="btn btn-info btn-sm w-100 btn-view-order"
                                    data-mesa-id="{{ $mesa->id }}" data-pedido-id="{{ $mesa->pedidoActivo->id }}" type="button">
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

{{-- Modal de cancelación --}}
<div class="modal fade" id="modalCancelarPedido" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle mr-2"></i>@lang('pedidos.cancel_order')
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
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
                                <input type="radio" name="tipo_cancelacion" value="completo" checked> @lang('pedidos.cancel_complete')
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
                        <textarea id="cancelObservaciones" name="observaciones" class="form-control" rows="3" placeholder="@lang('common.optional')"></textarea>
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

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function() {
            const baseUrl = '{{ rtrim(url('/'), '/') }}';
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const pedidosEditRouteTemplate = '{{ route('pedidos.edit', ['pedido' => ':id']) }}';
            const mesasAbrirRouteTemplate = '{{ route('mesas.abrir', ['mesa' => ':id']) }}';
            const mesaEstadoEndpoint = (id) => `${baseUrl}/mesas/${id}/estado`;
            const pedidosCancelarEndpoint = `${baseUrl}/pedidos`;
            let contextMenuOpen = null;
            document.addEventListener('click', function(e) {
                const stopAction = e.target.closest('[data-action="stop-propagation"]');
                if (stopAction) {
                    e.stopPropagation();
                }
                const card = e.target.closest('.mesa-clickeable');
                if (card && !stopAction) {
                    const mesaId = card.getAttribute('data-mesa-id');
                    const pedidoId = card.getAttribute('data-pedido-id');
                    abrirOEditarMesa(mesaId, pedidoId || null);
                }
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
                    Swal.fire({
                        title: title || @json(__('common.are_you_sure')),
                        text: text || @json(__('common.cannot_undo_action')),
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText,
                        cancelButtonText
                    }).then(result => {
                        if (result.isConfirmed) {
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
            window.abrirOEditarMesa = function(mesaId, pedidoId) {
                if (!mesaId) return;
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
                    } else if (data && data.error) {
                        Swal.fire(@json(__('common.error')), data.error, 'error');
                    } else {
                        location.reload();
                    }
                }).catch(err => {
                    console.error(err);
                    Swal.fire(@json(__('common.error')), @json(__('caja.could_not_open_table')), 'error');
                });
            };
            async function actualizarMesa(mesaId) {
                try {
                    const res = await fetch(mesaEstadoEndpoint(mesaId), {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (!data || !data.mesa) return;
                    const mesa = data.mesa;
                    const mesaCard = document.querySelector(`[data-mesa-id="${mesaId}"]`);
                    if (!mesaCard) return;
                    const estadoBadge = mesaCard.querySelector('.badge');
                    if (estadoBadge) {
                        estadoBadge.textContent = mesa.estado_formateado;
                        estadoBadge.className = `badge badge-${mesa.badge_class} badge-lg`;
                    }
                    const baseClasses = Array.from(mesaCard.classList).filter(c => !c.startsWith('estado-')).join(
                        ' ');
                    mesaCard.className = `${baseClasses} estado-${mesa.estado}`;
                    const pedidoInfo = mesaCard.querySelector('.pedido-info');
                    const tienePedido = mesa.pedido_activo && parseFloat(mesa.pedido_activo.total) > 0;
                    if (tienePedido) {
                        const html = `
                            <p class="mb-1">
                                <small class="text-muted">
                                    <i class="fas fa-receipt"></i> Pedido #${mesa.pedido_activo.id}
                                </small>
                            </p>
                            <p class="mb-0">
                                <strong class="text-primary">
                                    <i class="fas fa-dollar-sign"></i>
                                    ${parseFloat(mesa.pedido_activo.total).toFixed(2)}
                                </strong>
                            </p>
                        `;
                        if (!pedidoInfo) {
                            const cardBody = mesaCard.querySelector('.card-body');
                            const div = document.createElement('div');
                            div.className = 'mt-3 p-2 bg-light rounded pedido-info';
                            div.innerHTML = html;
                            cardBody.appendChild(div);
                        } else {
                            pedidoInfo.innerHTML = html;
                        }
                    } else if (pedidoInfo) {
                        pedidoInfo.remove();
                    }
                    if (mesa.pedido_activo && mesa.pedido_activo.id) {
                        mesaCard.setAttribute('data-pedido-id', mesa.pedido_activo.id);
                    } else {
                        mesaCard.removeAttribute('data-pedido-id');
                    }
                } catch (err) {
                    console.error(@json(__('caja.error_updating_table')), mesaId, err);
                }
            }
            let actualizacionIndex = 0;
            const BATCH_SIZE = 2;
            const INTERVAL_MS = 3000;
            setInterval(() => {
                const mesas = Array.from(document.querySelectorAll('[data-mesa-id]'));
                if (mesas.length === 0) return;
                for (let i = 0; i < BATCH_SIZE; i++) {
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

                const mesa = document.querySelector(`[data-mesa-id="${mesaId}"]`);
                if (!mesa) return;

                // Cerrar menú anterior
                if (contextMenuOpen) contextMenuOpen.remove();

                const estado = mesa.getAttribute('data-mesa-estado');
                const pedidoId = mesa.getAttribute('data-pedido-id');
                const tienePedido = pedidoId && pedidoId !== '';

                const menu = document.createElement('div');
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

                if (tienePedido && ['borrador', 'en_preparacion', 'lista', 'pagando'].includes(estado)) {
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

                menu.querySelectorAll('.btn-open-table').forEach(btn => {
                    btn.addEventListener('click', () => {
                        abrirOEditarMesa(mesaId, null);
                        menu.remove();
                    });
                });

                menu.querySelectorAll('.btn-view-order').forEach(btn => {
                    btn.addEventListener('click', () => {
                        window.location.href = pedidosEditRouteTemplate.replace(':id', pedidoId);
                        menu.remove();
                    });
                });

                menu.querySelectorAll('.btn-cobrar').forEach(btn => {
                    btn.addEventListener('click', () => {
                        window.location.href = pedidosEditRouteTemplate.replace(':id', pedidoId);
                        menu.remove();
                    });
                });

                menu.querySelectorAll('.btn-cancel-order').forEach(btn => {
                    btn.addEventListener('click', () => {
                        abrirModalCancelacion(pedidoId);
                        menu.remove();
                    });
                });
            }

            function abrirModalCancelacion(pedidoId) {
                $('#cancelPedidoId').val(pedidoId);
                $('#modalCancelarPedido').modal('show');
                cargarProductosPedido(pedidoId);
            }

            function cargarProductosPedido(pedidoId) {
                fetch(`${baseUrl}/pedidos/${pedidoId}/detalles-productos`, {
                    headers: {'Accept': 'application/json'}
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
                const stopAction = e.target.closest('[data-action="stop-propagation"]');

                // Cerrar menú contextual si se hace click fuera
                if (contextMenuOpen && !e.target.closest('.context-menu') && !e.target.closest('.btn-context-menu')) {
                    contextMenuOpen.remove();
                    contextMenuOpen = null;
                }

                if (e.target.closest('.btn-context-menu')) {
                    const mesaId = e.target.closest('[data-mesa-id]').getAttribute('data-mesa-id');
                    abrirContextMenu(e, mesaId);
                    return;
                }

                if (e.target.closest('.btn-open-table')) {
                    const mesaId = e.target.closest('[data-mesa-id]').getAttribute('data-mesa-id');
                    abrirOEditarMesa(mesaId, null);
                    return;
                }

                if (e.target.closest('.btn-view-order')) {
                    const pedidoId = e.target.closest('[data-mesa-id]').getAttribute('data-pedido-id');
                    if (pedidoId) window.location.href = pedidosEditRouteTemplate.replace(':id', pedidoId);
                    return;
                }

                const card = e.target.closest('.mesa-clickeable');
                if (card && !stopAction && !e.target.closest('.btn-context-menu')) {
                    const mesaId = card.getAttribute('data-mesa-id');
                    const pedidoId = card.getAttribute('data-pedido-id');
                    abrirOEditarMesa(mesaId, pedidoId || null);
                }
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
                    Array.from(document.querySelectorAll('#listadoProductos input:checked')).map(cb => cb.value) : [];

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
