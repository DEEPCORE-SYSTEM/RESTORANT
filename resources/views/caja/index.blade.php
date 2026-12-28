@extends('layouts.app')

@section('title')
    @lang('caja.title')
@endsection

@section('content')

    @if ($errors->any())
        <div class="row mb-3">
            <div class="col-12">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <h4 class="alert-heading">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <strong>@lang('common.error')</strong>
                    </h4>
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                    <button type="button" class="close" data-dismiss="alert" aria-label="@lang('common.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card card-success">

                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="info-box bg-info">
                                <span class="info-box-icon"><i class="fas fa-dollar-sign"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">@lang('caja.initial_amount')</span>
                                    <span
                                        class="info-box-number" id="kpiMontoApertura">S/.{{ number_format($turnoCaja->monto_apertura, 2) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-success">
                                <span class="info-box-icon"><i class="fas fa-chart-line"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">@lang('caja.total_sales')</span>
                                    <span class="info-box-number" id="kpiTotalVentas">S/.{{ number_format($totalVentas, 2) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-warning">
                                <span class="info-box-icon"><i class="fas fa-receipt"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">@lang('caja.total_orders')</span>
                                    <span class="info-box-number" id="kpiTotalPedidos">{{ $totalPedidos }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-danger">
                                <span class="info-box-icon"><i class="fas fa-minus-circle"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">@lang('caja.total_expenses')</span>
                                    <span class="info-box-number" id="kpiTotalGastos">S/.{{ number_format($totalGastos ?? 0, 2) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="mt-2">
                        <small class="text-muted">
                            <i class="fas fa-clock mr-1"></i>
                            <strong>@lang('caja.opening')</strong>: {{ $turnoCaja->fecha_apertura->format('d/m/Y H:i:s') }}
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="card-header">

        <div class="card-tools">
            @can('ver caja')
                <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#modalGastos">
                    <i class="fas fa-receipt mr-1"></i>
                    @lang('caja.expenses')
                </button>
            @endcan

            @can('venta para llevar')
                <a href="{{ route('caja.venta-para-llevar') }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-shopping-bag mr-2"></i>
                    @lang('caja.sale')
                </a>
            @endcan
            @can('cerrar caja')
                <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#modalCerrarCaja">
                    <i class="fas fa-lock mr-1"></i>
                    @lang('caja.close_cash')
                </button>
            @endcan

        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="col-12">
                <div class="card card-primary card-outline card-tabs">
                    <div class="card-header p-0 pt-1">
                        <ul class="nav nav-tabs" id="caja-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="mesas-tab" data-toggle="tab" href="#mesas" role="tab"
                                    aria-controls="mesas" aria-selected="true">
                                    <i class="fas fa-table mr-2"></i>
                                    @lang('menu.tables')
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="comandas-vivo-tab" data-toggle="tab" href="#comandas-vivo"
                                    role="tab" aria-controls="comandas-vivo" aria-selected="false">
                                    <i class="fas fa-bell mr-2"></i>
                                    @lang('caja.live_commands')
                                    <span class="badge badge-danger ml-1" id="cajaTabComandasBadge" style="display: none;">0</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="caja-tabs-content">
                            <div class="tab-pane fade show active" id="mesas" role="tabpanel"
                                aria-labelledby="mesas-tab">
                                <div class="row">
                                    @foreach ($mesas as $mesa)
                                        <div class="col-md-3 col-sm-4 col-6 mb-4">
                                            <div class="card mesa-card h-100 estado-{{ $mesa->estado }}"
                                                data-mesa-id="{{ $mesa->id }}">
                                                <div class="card-header">
                                                    <h3 class="card-title text-center w-100">
                                                        <i class="fas fa-table mr-2"></i>
                                                        <strong>{{ $mesa->numero }}</strong>
                                                    </h3>
                                                </div>
                                                <div class="card-body">
                                                    <p class="mb-2">
                                                        <i class="fas fa-map-marker-alt text-info"></i>
                                                        <small>{{ $mesa->ubicacion }}</small>
                                                    </p>
                                                    <p class="mb-2">
                                                        <i class="fas fa-users text-secondary"></i>
                                                        <small>@lang('common.capacity'): {{ $mesa->capacidad }}</small>
                                                    </p>
                                                    <p class="mb-2">
                                                        <span class="badge badge-{{ $mesa->badge_class }} badge-lg">
                                                            {{ $mesa->estado_formateado }}
                                                        </span>
                                                    </p>

                                                    @if (
                                                        $mesa->pedidoActivo &&
                                                            ($mesa->pedidoActivo->tiene_detalles ?? $mesa->pedidoActivo->detalles_count > 0) &&
                                                            $mesa->pedidoActivo->total > 0)
                                                        <div class="mt-3 p-2 bg-light rounded pedido-info">
                                                            <p class="mb-1">
                                                                <small class="text-muted">
                                                                    <i class="fas fa-receipt"></i> @lang('caja.order')
                                                                    #{{ $mesa->pedidoActivo->id }}
                                                                </small>
                                                            </p>
                                                            <p class="mb-0">
                                                                <strong class="text-primary">
                                                                    <i class="fas fa-dollar-sign"></i>
                                                                    {{ number_format($mesa->pedidoActivo->total, 2) }}
                                                                </strong>
                                                            </p>
                                                            @if ($mesa->pedidoActivo->mesero)
                                                                <p class="mb-0 mt-1">
                                                                    <small class="text-muted">
                                                                        <i class="fas fa-user mr-1"></i>
                                                                        {{ $mesa->pedidoActivo->mesero->name }}
                                                                    </small>
                                                                </p>
                                                            @endif
                                                            @if ($mesa->pedidoActivo->detalles && $mesa->pedidoActivo->detalles->isNotEmpty())
                                                                <ul class="caja-mesa-desglose list-unstyled mb-0 mt-2 pt-2 border-top">
                                                                    @foreach ($mesa->pedidoActivo->detalles->take(4) as $det)
                                                                        @php
                                                                            $netoDet = max(0, (float) $det->subtotal - (float) ($det->descuento ?? 0));
                                                                            $estadoDet = $det->estado ?: ($det->detallesComanda->isNotEmpty() ? 'pendiente' : 'sin_enviar');
                                                                        @endphp
                                                                        <li class="caja-mesa-desglose-item">
                                                                            <span class="caja-mesa-desglose-nombre" title="{{ $det->producto?->nombre }}">
                                                                                <span class="caja-item-dot estado-{{ $estadoDet }}"></span>
                                                                                <strong>{{ rtrim(rtrim(number_format((float) $det->cantidad, 2, '.', ''), '0'), '.') }}x</strong>
                                                                                {{ $det->producto?->nombre ?? __('common.product') }}
                                                                            </span>
                                                                            <span class="caja-mesa-desglose-precio">S/.{{ number_format($netoDet, 2) }}</span>
                                                                        </li>
                                                                    @endforeach
                                                                    @if ($mesa->pedidoActivo->detalles->count() > 4)
                                                                        <li class="text-muted text-center small mt-1">
                                                                            +{{ $mesa->pedidoActivo->detalles->count() - 4 }} @lang('caja.more_items')
                                                                        </li>
                                                                    @endif
                                                                </ul>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="card-footer">
                                                    @if (
                                                        $mesa->pedidoActivo &&
                                                            ($mesa->pedidoActivo->tiene_detalles ?? $mesa->pedidoActivo->detalles_count > 0) &&
                                                            $mesa->pedidoActivo->total > 0)
                                                        @can('procesar pagos')
                                                            @if (
                                                                $mesa->pedidoActivo->puede_pagar ??
                                                                    in_array($mesa->pedidoActivo->estado, ['pendiente_pago', 'parcialmente_pagado']))
                                                                <a href="{{ route('caja.pago', $mesa->pedidoActivo) }}"
                                                                    class="btn btn-primary btn-sm btn-block mb-2">
                                                                    <i class="fas fa-cash-register mr-2"></i>
                                                                    @lang('caja.process_payment')
                                                                </a>
                                                            @endif
                                                        @endcan
                                                        @can('ver mesas')
                                                            <a href="{{ route('pedidos.edit', $mesa->pedidoActivo) }}"
                                                                class="btn btn-info btn-sm btn-block">
                                                                <i class="fas fa-eye mr-2"></i>
                                                                @lang('mesas.view_order')
                                                            </a>
                                                        @endcan
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="tab-pane fade" id="comandas-vivo" role="tabpanel"
                                aria-labelledby="comandas-vivo-tab">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <small class="text-muted">
                                        <i class="fas fa-bolt text-warning mr-1"></i>
                                        @lang('caja.waiting_realtime_commands')
                                    </small>
                                    <button type="button" class="btn btn-outline-secondary btn-xs" id="btnMarcarTodasLeidasPanel">
                                        <i class="fas fa-check-double mr-1"></i>@lang('caja.mark_all_read')
                                    </button>
                                </div>
                                <div id="cajaComandasVivoList" class="caja-live-list">
                                    <div class="text-center text-muted py-5">
                                        <i class="fas fa-satellite-dish fa-2x mb-2"></i>
                                        <p class="mb-0">@lang('caja.waiting_realtime_commands')</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>



        <div class="col-md-4">
            <div class="col-12">
                <div class="card card-success card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-history mr-2"></i>
                            @lang('caja.sales_history')
                        </h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-bordered mb-0">
                                <thead class="thead-light">
                                    <tr>

                                        <th>@lang('common.table')</th>
                                        <th>@lang('caja.waiter')</th>
                                        <th>@lang('common.client')</th>
                                        <th class="col-hist-total">@lang('common.total')</th>
                                        <th class="col-hist-method">@lang('caja.payment_method')</th>
                                        <th class="col-hist-date">@lang('caja.date_time')</th>
                                    </tr>
                                </thead>
                                <tbody id="historialVentasBody">
                                    @forelse($historialVentas as $venta)
                                        <tr>

                                            <td>
                                                @if ($venta->mesa)
                                                    <i class="fas fa-table mr-1"></i>
                                                    {{ $venta->mesa->numero }}
                                                @else
                                                    <i class="fas fa-shopping-bag mr-1 text-info"></i>
                                                    <span class="text-muted">@lang('common.takeout')</span>
                                                @endif
                                            </td>
                                            <td>
                                                <i class="fas fa-user mr-1"></i>
                                                {{ $venta->mesero->name }}
                                            </td>
                                            <td>
                                                @if ($venta->cliente)
                                                    <i class="fas fa-user-tie mr-1"></i>
                                                    {{ $venta->cliente->nombre_completo }}
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <strong
                                                    class="text-success">S/.{{ number_format($venta->total, 2) }}</strong>
                                            </td>
                                            <td>
                                                @foreach ($venta->metodos_pago ?? [] as $metodo)
                                                    <span class="badge badge-info mr-1">
                                                        {{ __('caja.payment_method_' . $metodo) !== 'caja.payment_method_' . $metodo ? __('caja.payment_method_' . $metodo) : ucfirst(str_replace('_', ' ', $metodo)) }}
                                                    </span>
                                                @endforeach
                                            </td>
                                            <td>
                                                <small>
                                                    <i class="fas fa-clock mr-1"></i>
                                                    {{ $venta->updated_at->format('d/m/Y H:i:s') }}
                                                </small>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <div class="text-muted">
                                                    <i class="fas fa-inbox fa-2x mb-2"></i>
                                                    <p class="mb-0">@lang('caja.no_sales_in_shift')</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="thead-light">
                                    <tr>
                                        <th colspan="4" class="text-right"><strong>@lang('caja.shift_total')</strong></th>
                                        <th class="text-success"><strong id="historialVentasTotal">S/.{{ number_format($totalVentas, 2) }}</strong>
                                        </th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('caja.partials.modales-gastos')
    @include('caja.partials.modal-cerrar-caja')
@endsection


@push('scripts')
    <script>
        (function() {
            const baseUrl = '{{ url('/') }}';
            const routeTemplates = {
                pago: '{{ route('caja.pago', ['pedido' => ':id']) }}',
                edit: '{{ route('pedidos.edit', ['pedido' => ':id']) }}',
                eliminarBorrador: '{{ route('pedidos.eliminar-borrador', ['pedido' => ':id']) }}',
                mesasEstado: '{{ route('caja.mesas-estado') }}',
                resumenVivo: '{{ route('caja.resumen-vivo') }}',
                abrirVista: '{{ route('caja.abrir-vista') }}'
            };
            const permissions = {
                procesarPagos: {{ auth()->user()->can('procesar pagos') ? 'true' : 'false' }},
                verMesas: {{ auth()->user()->can('ver mesas') ? 'true' : 'false' }}
            };
            const csrfToken = '{{ csrf_token() }}';

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function buildUrl(template, id) {
                return template.replace(':id', id);
            }

            function formatQty(qty) {
                const n = parseFloat(qty || 0);
                return Number.isInteger(n) ? String(n) : n.toFixed(2).replace(/\.?0+$/, '');
            }

            function buildDesgloseHtml(detalles) {
                if (!Array.isArray(detalles) || detalles.length === 0) return '';

                const visibles = detalles.slice(0, 4);
                const itemsHtml = visibles.map((det) => {
                    const neto = det.subtotal_neto !== undefined
                        ? parseFloat(det.subtotal_neto)
                        : Math.max(0, parseFloat(det.subtotal || 0) - parseFloat(det.descuento || 0));
                    const estado = escapeHtml(det.estado || 'pendiente');

                    return `
                        <li class="caja-mesa-desglose-item">
                            <span class="caja-mesa-desglose-nombre" title="${escapeHtml(det.nombre)}">
                                <span class="caja-item-dot estado-${estado}"></span>
                                <strong>${formatQty(det.cantidad)}x</strong>
                                ${escapeHtml(det.nombre)}
                            </span>
                            <span class="caja-mesa-desglose-precio">S/.${neto.toFixed(2)}</span>
                        </li>
                    `;
                }).join('');

                const moreItemsLabel = @json(__('caja.more_items'));
                const extraHtml = detalles.length > 4
                    ? `<li class="text-muted text-center small mt-1">+${detalles.length - 4} ${escapeHtml(moreItemsLabel)}</li>`
                    : '';

                return `<ul class="caja-mesa-desglose list-unstyled mb-0 mt-2 pt-2 border-top">${itemsHtml}${extraHtml}</ul>`;
            }

            function buildPedidoInfoHtml(pedido) {
                const meseroHtml = pedido.mesero_nombre
                    ? `<p class="mb-0 mt-1">
                            <small class="text-muted">
                                <i class="fas fa-user mr-1"></i>
                                ${escapeHtml(pedido.mesero_nombre)}
                            </small>
                       </p>`
                    : '';

                return `
                    <p class="mb-1">
                        <small class="text-muted">
                            <i class="fas fa-receipt"></i> @lang('caja.order') #${Number(pedido.id)}
                        </small>
                    </p>
                    <p class="mb-0">
                        <strong class="text-primary">
                            <i class="fas fa-dollar-sign"></i>
                            ${parseFloat(pedido.total || 0).toFixed(2)}
                        </strong>
                    </p>
                    ${meseroHtml}
                    ${buildDesgloseHtml(pedido.detalles)}
                `;
            }

            function buildFooterHtml(pedido) {
                let html = '';
                const puedePagar = Boolean(pedido.puede_pagar) ||
                    ['pendiente_pago', 'parcialmente_pagado'].includes(pedido.estado);

                if (permissions.procesarPagos && puedePagar) {
                    html += `<a href="${buildUrl(routeTemplates.pago, pedido.id)}" class="btn btn-primary btn-sm btn-block mb-2">
                        <i class="fas fa-cash-register mr-2"></i>
                        @lang('caja.process_payment')
                    </a>`;
                }
                if (permissions.verMesas) {
                    html += `<a href="${buildUrl(routeTemplates.edit, pedido.id)}" class="btn btn-info btn-sm btn-block">
                        <i class="fas fa-eye mr-2"></i>
                        @lang('mesas.view_order')
                    </a>`;
                }
                return html;
            }

            function aplicarSnapshotMesa(mesa, resaltar = false) {
                if (!mesa || !mesa.id) return;

                const mesaCard = document.querySelector(`#mesas [data-mesa-id="${mesa.id}"]`);
                if (!mesaCard) return;

                const estadoBadge = mesaCard.querySelector('.card-body .badge');
                if (estadoBadge) {
                    estadoBadge.textContent = mesa.estado_formateado;
                    estadoBadge.className = `badge badge-${mesa.badge_class} badge-lg`;
                }

                mesaCard.className = `card mesa-card h-100 estado-${mesa.estado}`;

                const pedidoInfo = mesaCard.querySelector('.pedido-info');
                const cardFooter = mesaCard.querySelector('.card-footer');
                const pedido = mesa.pedido_activo;
                const tieneDetalles = pedido && (Number(pedido.detalles_count || 0) > 0) && parseFloat(pedido.total || 0) > 0;

                if (tieneDetalles) {
                    const pedidoHtml = buildPedidoInfoHtml(pedido);
                    if (pedidoInfo) {
                        pedidoInfo.innerHTML = pedidoHtml;
                    } else {
                        const cardBody = mesaCard.querySelector('.card-body');
                        const pedidoDiv = document.createElement('div');
                        pedidoDiv.className = 'mt-3 p-2 bg-light rounded pedido-info';
                        pedidoDiv.innerHTML = pedidoHtml;
                        cardBody.appendChild(pedidoDiv);
                    }

                    if (cardFooter) {
                        cardFooter.innerHTML = buildFooterHtml(pedido);
                    }
                } else {
                    if (pedidoInfo) pedidoInfo.remove();
                    if (cardFooter) cardFooter.innerHTML = '';
                }

                if (resaltar) {
                    mesaCard.classList.remove('mesa-actualizada-flash');
                    void mesaCard.offsetWidth;
                    mesaCard.classList.add('mesa-actualizada-flash');
                    window.setTimeout(() => mesaCard.classList.remove('mesa-actualizada-flash'), 1800);
                }
            }

            function actualizarMesa(mesaId, resaltar = false) {
                return axios.get(`${baseUrl}/mesas/${mesaId}/estado`)
                    .then(response => {
                        if (!response.data?.mesa) return;
                        aplicarSnapshotMesa(response.data.mesa, resaltar);
                    })
                    .catch(error => console.error(@json(__('caja.error_updating_table')) + ':', error));
            }

            function sincronizarTodasLasMesas() {
                return axios.get(routeTemplates.mesasEstado)
                    .then(response => {
                        const mesas = response.data?.mesas;
                        if (!Array.isArray(mesas)) return;
                        mesas.forEach(mesa => aplicarSnapshotMesa(mesa, false));
                    })
                    .catch(error => console.warn(@json(__('caja.error_updating_table')) + ':', error));
            }

            function eliminarBorrador(pedidoId) {
                if (!confirm('@lang('caja.are_you_sure_delete_draft')')) return;

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = buildUrl(routeTemplates.eliminarBorrador, pedidoId);

                const inputs = [{
                        name: '_token',
                        value: csrfToken
                    },
                    {
                        name: '_method',
                        value: 'DELETE'
                    }
                ];

                inputs.forEach(({
                    name,
                    value
                }) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = value;
                    form.appendChild(input);
                });

                document.body.appendChild(form);
                form.submit();
            }

            const turnoActual = {{ (int) $turnoCaja->id }};
            let redirigiendo = false;

            function sincronizarResumenTurno() {
                return axios.get(routeTemplates.resumenVivo)
                    .then(response => {
                        const data = response.data;
                        if (!data?.success) return;

                        if (redirigiendo) return;
                        if (data.caja_abierta === false) {
                            redirigiendo = true;
                            window.location.replace(routeTemplates.abrirVista);
                            return;
                        }

                        const ventasEl = document.getElementById('kpiTotalVentas');
                        const pedidosEl = document.getElementById('kpiTotalPedidos');
                        const gastosEl = document.getElementById('kpiTotalGastos');
                        const histTotalEl = document.getElementById('historialVentasTotal');

                        if (ventasEl) ventasEl.textContent = `S/.${parseFloat(data.total_ventas || 0).toFixed(2)}`;
                        if (pedidosEl) pedidosEl.textContent = String(data.total_pedidos || 0);
                        if (gastosEl) gastosEl.textContent = `S/.${parseFloat(data.total_gastos || 0).toFixed(2)}`;
                        if (histTotalEl) histTotalEl.textContent = `S/.${parseFloat(data.total_ventas || 0).toFixed(2)}`;

                        const tbody = document.getElementById('historialVentasBody');
                        if (tbody && Array.isArray(data.historial_ventas)) {
                            if (data.historial_ventas.length === 0) {
                                tbody.innerHTML = `
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="fas fa-inbox fa-2x mb-2"></i>
                                                <p class="mb-0">@lang('caja.no_sales_in_shift')</p>
                                            </div>
                                        </td>
                                    </tr>
                                `;
                            } else {
                                tbody.innerHTML = data.historial_ventas.map((venta) => {
                                    const mesaHtml = venta.mesa_numero
                                        ? `<i class="fas fa-table mr-1"></i> ${escapeHtml(venta.mesa_numero)}`
                                        : `<i class="fas fa-shopping-bag mr-1 text-info"></i> <span class="text-muted">@lang('common.takeout')</span>`;
                                    const clienteHtml = venta.cliente_nombre
                                        ? `<i class="fas fa-user-tie mr-1"></i> ${escapeHtml(venta.cliente_nombre)}`
                                        : `<span class="text-muted">-</span>`;
                                    const metodosHtml = (venta.metodos_pago || []).map((m) =>
                                        `<span class="badge badge-info mr-1">${escapeHtml(String(m).replace(/_/g, ' ').replace(/^\w/, c => c.toUpperCase()))}</span>`
                                    ).join('');

                                    return `
                                        <tr>
                                            <td>${mesaHtml}</td>
                                            <td><i class="fas fa-user mr-1"></i> ${escapeHtml(venta.mesero_nombre)}</td>
                                            <td>${clienteHtml}</td>
                                            <td><strong class="text-success">S/.${parseFloat(venta.total || 0).toFixed(2)}</strong></td>
                                            <td>${metodosHtml}</td>
                                            <td><small><i class="fas fa-clock mr-1"></i> ${escapeHtml(venta.fecha_hora)}</small></td>
                                        </tr>
                                    `;
                                }).join('');
                            }
                        }
                    })
                    .catch(error => console.warn('Error sincronizando resumen de caja:', error));
            }

            // Recepción en tiempo real desde bus global (SSE / Echo / Polling incremental)
            window.addEventListener('app:realtime', (customEvent) => {
                const evento = customEvent.detail?.evento;
                if (!evento) return;

                if (evento.tipo === 'caja_cerrada') {
                    const turnoCerrado = evento.turno_caja_id ?? evento.payload?.turno_caja_id;
                    if (!redirigiendo && (!turnoCerrado || Number(turnoCerrado) === turnoActual)) {
                        sincronizarResumenTurno();
                    }
                    return;
                }

                const payload = evento.payload || {};
                const resaltar = [
                    'comanda_generada',
                    'cuenta_solicitada',
                    'pedido_listo',
                    'detalle_comanda_preparando',
                    'detalle_comanda_listo',
                    'comanda_completa'
                ].includes(evento.tipo);

                if (Array.isArray(payload.mesas_afectadas) && payload.mesas_afectadas.length > 0) {
                    payload.mesas_afectadas.forEach(mesa => aplicarSnapshotMesa(mesa, resaltar));
                } else if (payload.mesa) {
                    aplicarSnapshotMesa(payload.mesa, resaltar);
                } else if (evento.mesa_id) {
                    actualizarMesa(evento.mesa_id, resaltar);
                }

                if (['pago_completado', 'pago_parcial', 'gasto_actualizado', 'pedido_cancelado', 'pedido_actualizado'].includes(evento.tipo)) {
                    sincronizarResumenTurno();
                }
            });

            // Resincronización completa en lote solo como red de seguridad (cada 30s o al volver a la pestaña)
            window.setInterval(() => {
                if (!document.hidden) {
                    sincronizarTodasLasMesas();
                }
            }, 30000);

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    sincronizarTodasLasMesas();
                }
            });

            if (typeof BroadcastChannel !== 'undefined') {
                new BroadcastChannel('mesas-update').addEventListener('message', (event) => {
                    if (event.data?.mesa_id) actualizarMesa(event.data.mesa_id, true);
                });
            }

            $(document).on('click', '.btn-eliminar-borrador', function() {
                eliminarBorrador($(this).data('pedido-id'));
            });

            function actualizarTotalGastosEnVista(totalGastos) {
                $('.info-box:has(.fa-minus-circle) .info-box-number').text(`S/.${parseFloat(totalGastos).toFixed(2)}`);

                const montoApertura = parseFloat('{{ $turnoCaja->monto_apertura }}');
                const totalVentas = parseFloat('{{ $totalVentas }}');
                const montoEsperado = montoApertura + totalVentas - totalGastos;
                $('.info-box:has(.fa-calculator) .info-box-number').text(`S/.${montoEsperado.toFixed(2)}`);
            }

            $(document).on('gastosCargados', function(e, totalGastos) {
                actualizarTotalGastosEnVista(totalGastos);
            });
        })();
    </script>
@endpush
