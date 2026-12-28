{{-- Resumen del Pedido --}}
<div class="col-lg-6">
    <div class="card card-primary card-outline">
        <div class="card-header bg-primary d-flex align-items-center justify-content-between">
            <h3 class="card-title text-white mb-0">
                <i class="fas fa-receipt mr-2"></i>
                @lang('caja.order_summary')
            </h3>
            <div class="d-flex align-items-center">
                <span class="badge badge-{{ $pedido->badge_class }} mr-2" id="pagoPedidoEstadoBadge">
                    {{ $pedido->estado_formateado }}
                </span>
                <span class="badge badge-light badge-pill d-md-none font-weight-bold px-2 py-1">
                    S/.{{ number_format($pedido->total, 2) }}
                </span>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4 col-4 mb-2 mb-md-0 px-1 px-md-2">
                    <div class="info-box mb-0 p-1 p-md-2">
                        <span class="info-box-icon bg-info elevation-1">
                            @if ($pedido->mesa)
                                <i class="fas fa-table"></i>
                            @else
                                <i class="fas fa-shopping-bag"></i>
                            @endif
                        </span>
                        <div class="info-box-content p-1 p-md-2">
                            <span class="info-box-text">
                                @if ($pedido->mesa)
                                    @lang('common.table')
                                @else
                                    @lang('common.type')
                                @endif
                            </span>
                            <span class="info-box-number">
                                @if ($pedido->mesa)
                                    {{ $pedido->mesa->numero }}
                                @else
                                    @lang('common.takeout')
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-4 mb-2 mb-md-0 px-1 px-md-2">
                    <div class="info-box mb-0 p-1 p-md-2">
                        <span class="info-box-icon bg-warning elevation-1">
                            <i class="fas fa-user"></i>
                        </span>
                        <div class="info-box-content p-1 p-md-2">
                            <span class="info-box-text">@lang('caja.waiter')</span>
                            <span class="info-box-number">{{ $pedido->mesero->name }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-4 mb-2 mb-md-0 px-1 px-md-2">
                    <div class="info-box mb-0 p-1 p-md-2">
                        <span class="info-box-icon bg-primary elevation-1">
                            <i class="fas fa-clock"></i>
                        </span>
                        <div class="info-box-content p-1 p-md-2">
                            <span class="info-box-text">@lang('common.date')</span>
                            <span class="info-box-number info-box-number-sm">
                                {{ $pedido->created_at->format('d/m/Y H:i') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-primary mb-0">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-list mr-2"></i>
                        @lang('caja.order_items')
                        <span
                            class="badge badge-light ml-2">{{ $pedido->total_detalles ?? ($pedido->detalles_count ?? $pedido->detalles->count()) }}</span>
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body" id="seccionItemsPedido">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th>@lang('productos.name')</th>
                                    <th class="text-center col-rp-qty">@lang('common.quantity')</th>
                                    <th class="text-right col-rp-price">@lang('productos.price')</th>
                                    <th class="text-right col-rp-price">@lang('common.discount')</th>
                                    <th class="text-right col-rp-subtotal">@lang('common.subtotal')</th>
                                    @can('aplicar descuentos')
                                        <th class="text-center col-rp-actions">@lang('productos.actions')</th>
                                    @endcan
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pedido->detalles as $detalle)
                                    <tr data-detalle-id="{{ $detalle->id }}" class="item-row">
                                        @php
                                            $enviado = $detalle->detallesComanda->isNotEmpty();
                                            $estadoItem = $detalle->estado ?: ($enviado ? 'pendiente' : 'sin_enviar');
                                            $estadoBadgeMap = [
                                                'listo' => ['success', __('mesas.ready')],
                                                'preparando' => ['warning', __('caja.preparing')],
                                                'pendiente' => ['info', __('caja.pending')],
                                                'sin_enviar' => ['secondary', __('pedidos.draft') ?? 'Borrador'],
                                            ];
                                            [$itemBadgeClass, $itemEstadoTexto] = $estadoBadgeMap[$estadoItem] ?? ['secondary', ucfirst($estadoItem)];
                                        @endphp
                                        <td>
                                            <div class="d-flex align-items-center flex-wrap">
                                                <span class="font-weight-bold mr-2">{{ $detalle->producto->nombre }}</span>
                                                <span class="badge badge-{{ $itemBadgeClass }} badge-sm js-detalle-estado-badge"
                                                    data-detalle-estado-id="{{ $detalle->id }}">
                                                    {{ $itemEstadoTexto }}
                                                </span>
                                            </div>
                                            @if ($detalle->observaciones)
                                                <small class="text-info d-block">
                                                    <i class="fas fa-info-circle"></i> {{ $detalle->observaciones }}
                                                </small>
                                            @endif
                                        </td>
                                        <td class="text-center align-middle">
                                            <span class="badge badge-secondary">{{ $detalle->cantidad }}</span>
                                        </td>
                                        <td class="text-right align-middle">
                                            S/.{{ number_format($detalle->precio_unitario, 2) }}
                                        </td>
                                        <td class="text-right align-middle">
                                            <div class="descuento-display-{{ $detalle->id }}">
                                                @if ($detalle->descuento != 0)
                                                    @if ($detalle->descuento > 0)
                                                        <span class="badge badge-danger">
                                                            -S/.{{ number_format($detalle->descuento, 2) }}
                                                        </span>
                                                    @else
                                                        <span class="badge badge-success">
                                                            +S/.{{ number_format(abs($detalle->descuento), 2) }}
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="text-muted small">S/.0.00</span>
                                                @endif
                                            </div>
                                            @can('aplicar descuentos')
                                                <div class="descuento-edit-{{ $detalle->id }}" style="display: none;">
                                                    <div class="input-group input-group-sm">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text">S/.</span>
                                                        </div>
                                                        <input type="number" step="any"
                                                            class="form-control form-control-sm descuento-input"
                                                            value="{{ $detalle->descuento }}"
                                                            data-detalle-id="{{ $detalle->id }}"
                                                            data-subtotal="{{ $detalle->subtotal }}">
                                                        <div class="input-group-append">
                                                            <button type="button"
                                                                class="btn btn-success btn-sm btn-guardar-descuento"
                                                                data-detalle-id="{{ $detalle->id }}">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                            <button type="button"
                                                                class="btn btn-secondary btn-sm btn-cancelar-descuento"
                                                                data-detalle-id="{{ $detalle->id }}">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endcan
                                        </td>
                                        <td class="text-right font-weight-bold align-middle">
                                            <div class="subtotal-display-{{ $detalle->id }}">
                                                @if ($detalle->descuento != 0)
                                                    <small class="text-muted d-block text-decoration-line-through">
                                                        S/.{{ number_format($detalle->subtotal, 2) }}
                                                    </small>
                                                    @if ($detalle->descuento > 0)
                                                        <span class="text-danger">
                                                            S/.{{ number_format($detalle->subtotal - $detalle->descuento, 2) }}
                                                        </span>
                                                    @else
                                                        <span class="text-success">
                                                            S/.{{ number_format($detalle->subtotal - $detalle->descuento, 2) }}
                                                        </span>
                                                    @endif
                                                @else
                                                    S/.{{ number_format($detalle->subtotal, 2) }}
                                                @endif
                                            </div>
                                        </td>
                                        @can('aplicar descuentos')
                                            <td class="text-center align-middle">
                                                <button type="button" class="btn btn-warning btn-xs btn-editar-descuento"
                                                    data-detalle-id="{{ $detalle->id }}" title="@lang('common.edit_discount')">
                                                    <i class="fas fa-tag"></i>
                                                </button>
                                                @if (!$detalle->detallesComanda->isEmpty())
                                                    <br><small class="text-muted" title="@lang('pedidos.product_sent')">
                                                        <i class="fas fa-utensils"></i>
                                                    </small>
                                                @endif
                                            </td>
                                        @endcan
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="bg-light p-3 rounded mt-3">
                        <div class="row mb-2">
                            <div class="col-6">
                                <small class="text-muted">@lang('common.subtotal'):</small>
                            </div>
                            <div class="col-6 text-right">
                                <strong>S/.{{ number_format($pedido->subtotal, 2) }}</strong>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-6">
                                <small class="text-muted">@lang('common.tax'):</small>
                            </div>
                            <div class="col-6 text-right">
                                <strong>S/.{{ number_format($pedido->impuesto, 2) }}</strong>
                            </div>
                        </div>
                        @if ($pedido->descuento != 0)
                            <div class="row mb-2">
                                <div class="col-6">
                                    <small
                                        class="{{ $pedido->descuento > 0 ? 'text-danger' : 'text-success' }}">@lang('common.discount'):</small>
                                </div>
                                <div class="col-6 text-right">
                                    <strong
                                        class="{{ $pedido->descuento > 0 ? 'text-danger' : 'text-success' }}">{{ $pedido->descuento > 0 ? '-' : '+' }}S/.{{ number_format(abs($pedido->descuento), 2) }}</strong>
                                </div>
                            </div>
                        @endif
                        <hr class="my-2">
                        <div class="row">
                            <div class="col-6">
                                <strong class="h5 mb-0">@lang('common.total'):</strong>
                            </div>
                            <div class="col-6 text-right">
                                <strong class="h4 text-primary mb-0">
                                    S/.{{ number_format($pedido->total, 2) }}
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
