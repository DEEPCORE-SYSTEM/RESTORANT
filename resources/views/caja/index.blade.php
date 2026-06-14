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
                        <div>{!! $error !!}</div>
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
                                        class="info-box-number">S/.{{ number_format($turnoCaja->monto_apertura, 2) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-success">
                                <span class="info-box-icon"><i class="fas fa-chart-line"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">@lang('caja.total_sales')</span>
                                    <span class="info-box-number">S/.{{ number_format($totalVentas, 2) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-warning">
                                <span class="info-box-icon"><i class="fas fa-receipt"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">@lang('caja.total_orders')</span>
                                    <span class="info-box-number">{{ $totalPedidos }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-danger">
                                <span class="info-box-icon"><i class="fas fa-minus-circle"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">@lang('caja.total_expenses')</span>
                                    <span class="info-box-number">S/.{{ number_format($totalGastos ?? 0, 2) }}</span>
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
                                <tbody>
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
                                                        {{ ucfirst(str_replace('_', ' ', $metodo)) }}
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
                                        <th class="text-success"><strong>S/.{{ number_format($totalVentas, 2) }}</strong>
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
                eliminarBorrador: '{{ route('pedidos.eliminar-borrador', ['pedido' => ':id']) }}'
            };
            const csrfToken = '{{ csrf_token() }}';

            function buildUrl(template, id) {
                return template.replace(':id', id);
            }

            function buildPedidoInfoHtml(pedido) {
                return `
                    <p class="mb-1">
                        <small class="text-muted">
                            <i class="fas fa-receipt"></i> @lang('caja.order') #${pedido.id}
                        </small>
                    </p>
                    <p class="mb-0">
                        <strong class="text-primary">
                            <i class="fas fa-dollar-sign"></i>
                            ${parseFloat(pedido.total).toFixed(2)}
                        </strong>
                    </p>
                `;
            }

            function buildFooterHtml(pedido) {
                let html = '';
                if (['pendiente_pago', 'parcialmente_pagado'].includes(pedido.estado)) {
                    html += `<a href="${buildUrl(routeTemplates.pago, pedido.id)}" class="btn btn-primary btn-sm btn-block mb-2">
                        <i class="fas fa-cash-register mr-2"></i>
                        Procesar Pago
                    </a>`;
                }
                html += `<a href="${buildUrl(routeTemplates.edit, pedido.id)}" class="btn btn-info btn-sm btn-block">
                    <i class="fas fa-eye mr-2"></i>
                    @lang('mesas.view_order')
                </a>`;
                return html;
            }

            function actualizarMesa(mesaId) {
                axios.get(`${baseUrl}/mesas/${mesaId}/estado`)
                    .then(response => {
                        if (!response.data?.mesa) return;

                        const mesa = response.data.mesa;
                        const mesaCard = document.querySelector(`[data-mesa-id="${mesaId}"]`);
                        if (!mesaCard) return;

                        const estadoBadge = mesaCard.querySelector('.badge');
                        if (estadoBadge) {
                            estadoBadge.textContent = mesa.estado_formateado;
                            estadoBadge.className = `badge badge-${mesa.badge_class} badge-lg`;
                        }

                        mesaCard.className = `card mesa-card h-100 estado-${mesa.estado}`;

                        const pedidoInfo = mesaCard.querySelector('.pedido-info');
                        const cardFooter = mesaCard.querySelector('.card-footer');

                        if (mesa.pedido_activo && mesa.pedido_activo.detalles_count > 0 && parseFloat(mesa
                                .pedido_activo.total) > 0) {
                            const pedidoHtml = buildPedidoInfoHtml(mesa.pedido_activo);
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
                                cardFooter.innerHTML = buildFooterHtml(mesa.pedido_activo);
                            }
                        } else {
                            if (pedidoInfo) pedidoInfo.remove();
                            if (cardFooter) cardFooter.innerHTML = '';
                        }
                    })
                    .catch(error => console.error(@json(__('caja.error_updating_table')) + ':', error));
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

            let actualizacionIndex = 0;
            setInterval(() => {
                if (document.querySelector('#mesas-tab.active')) {
                    const mesas = document.querySelectorAll('#mesas [data-mesa-id]');
                    if (mesas.length > 0) {
                        const mesaId = mesas[actualizacionIndex % mesas.length].getAttribute('data-mesa-id');
                        if (mesaId) actualizarMesa(mesaId);
                        actualizacionIndex++;
                    }
                }
            }, 8000);

            if (typeof BroadcastChannel !== 'undefined') {
                new BroadcastChannel('mesas-update').addEventListener('message', (event) => {
                    if (event.data?.mesa_id) actualizarMesa(event.data.mesa_id);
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
                        // Mostrar el tab de mesas después de que se carguen los datos
            $(document).ready(function() {
                // Esperar a que todo el contenido esté cargado
                setTimeout(function() {
                    $('#loading-mesas').fadeOut(300, function() {
                        $('#caja-tabs-content').fadeIn(300);
                        $('#mesas-tab-item').fadeIn(300);
                    });
                }, 100);
            });
        })();
    </script>
@endpush
