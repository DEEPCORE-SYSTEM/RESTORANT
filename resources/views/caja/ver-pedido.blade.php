@extends('layouts.app')

@section('title', __('caja.order_detail_title') . ' #' . $pedido->id)

@section('content')

    <div class="row mb-3">
        <div class="col-md-6">
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-info-circle mr-2"></i>
                        @lang('caja.order_info')
                    </h3>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th width="40%">@lang('caja.id_label_colon')</th>
                            <td><strong>#{{ $pedido->id }}</strong></td>
                        </tr>
                        <tr>
                            <th>@lang('caja.date_label_colon')</th>
                            <td>{{ $pedido->created_at->format('d/m/Y H:i:s') }}</td>
                        </tr>
                        <tr>
                            <th>@lang('caja.status_label_colon')</th>
                            <td>
                                <span class="badge badge-success">@lang('mesas.paid')</span>
                            </td>
                        </tr>
                        <tr>
                            <th>@lang('common.table_type'):</th>
                            <td>
                                @if ($pedido->mesa)
                                    <span class="badge badge-info">@lang('common.table') {{ $pedido->mesa->numero }}</span>
                                @else
                                    <span class="badge badge-secondary">@lang('common.takeout')</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>@lang('caja.waiter')</th>
                            <td>{{ $pedido->mesero->name ?? __('common.not_available') }}</td>
                        </tr>
                        @if ($pedido->cliente)
                            <tr>
                                <th>@lang('caja.client_label_colon')</th>
                                <td>{{ $pedido->cliente->nombre ?? $pedido->cliente->razon_social }}</td>
                            </tr>
                        @endif
                        @if ($pedido->tipo_documento)
                            <tr>
                                <th>@lang('caja.document_type')</th>
                                <td>{{ __('caja.doc_type_' . $pedido->tipo_documento) !== 'caja.doc_type_' . $pedido->tipo_documento ? __('caja.doc_type_' . $pedido->tipo_documento) : ucfirst($pedido->tipo_documento) }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-success">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-dollar-sign mr-2"></i>
                        @lang('caja.financial_summary')
                    </h3>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th width="40%">@lang('caja.subtotal_label_colon')</th>
                            <td class="text-right">S/.{{ number_format($pedido->subtotal, 2) }}</td>
                        </tr>
                        <tr>
                            <th>@lang('caja.tax_label_colon')</th>
                            <td class="text-right">S/.{{ number_format($pedido->impuesto, 2) }}</td>
                        </tr>
                        <tr>
                            <th>@lang('caja.discount_label_colon')</th>
                            <td class="text-right text-danger">-S/.{{ number_format($pedido->descuento, 2) }}</td>
                        </tr>
                        <tr class="bg-light">
                            <th><strong>@lang('caja.total_label_colon')</strong></th>
                            <td class="text-right">
                                <strong class="text-success">S/.{{ number_format($pedido->total, 2) }}</strong>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>


    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-shopping-cart mr-2"></i>
                        @lang('caja.order_products')
                    </h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>@lang('common.product_label')</th>
                                <th>@lang('caja.category_label')</th>
                                <th class="text-right">@lang('caja.quantity_label_colon_table')</th>
                                <th class="text-right">@lang('caja.unit_price')</th>
                                <th class="text-right">@lang('common.discount')</th>
                                <th class="text-right">@lang('caja.subtotal_label_colon_table')</th>
                                <th>@lang('caja.observations_label_table')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pedido->detalles as $detalle)
                                <tr>
                                    <td>
                                        <strong>{{ $detalle->producto->nombre }}</strong>
                                    </td>
                                    <td>
                                        <span class="badge badge-secondary">
                                            {{ $detalle->producto->categoria->nombre ?? __('caja.no_category') }}
                                        </span>
                                    </td>
                                    <td class="text-right">{{ $detalle->cantidad }}</td>
                                    <td class="text-right">S/.{{ number_format($detalle->precio_unitario, 2) }}</td>
                                    <td class="text-right text-danger">
                                        @if ($detalle->descuento > 0)
                                            -S/.{{ number_format($detalle->descuento, 2) }}
                                        @else
                                            S/.0.00
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold">
                                        S/.{{ number_format($detalle->subtotal - $detalle->descuento, 2) }}
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ $detalle->observaciones ?? '-' }}</small>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                        <p class="text-muted">@lang('caja.no_products_in_order')</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-light">
                                <th colspan="5" class="text-right">@lang('caja.totals_label')</th>
                                <th class="text-right">
                                    S/.{{ number_format($pedido->detalles->sum('subtotal') - $pedido->detalles->sum('descuento'), 2) }}
                                </th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>


    @if ($pedido->tiene_pagos)
        <div class="row mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-money-bill-wave mr-2"></i>
                            @lang('caja.payments_made')
                        </h3>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>@lang('caja.date_label_table')</th>
                                    <th>@lang('caja.payment_method_label_table')</th>
                                    <th class="text-right">@lang('caja.amount_label_table')</th>
                                    <th>@lang('caja.cashier_label')</th>
                                    <th>@lang('caja.shift_label')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pedido->pagos as $pago)
                                    <tr>
                                        <td>{{ $pago->created_at->format('d/m/Y H:i:s') }}</td>
                                        <td>
                                            <span class="badge badge-primary">
                                                {{ __('caja.payment_method_' . $pago->metodo_pago) !== 'caja.payment_method_' . $pago->metodo_pago ? __('caja.payment_method_' . $pago->metodo_pago) : ucfirst(str_replace('_', ' ', $pago->metodo_pago)) }}
                                            </span>
                                        </td>
                                        <td class="text-right font-weight-bold">
                                            S/.{{ number_format($pago->monto, 2) }}
                                        </td>
                                        <td>{{ $pago->cajero->name ?? __('common.not_available') }}</td>
                                        <td>
                                            @if ($pago->turnoCaja)
                                                <a href="{{ route('caja.show-turno', $pago->turnoCaja) }}">
                                                    @lang('caja.shift_number'){{ $pago->turnoCaja->id }}
                                                </a>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="bg-light">
                                    <th colspan="3" class="text-right">@lang('caja.total_paid_label')</th>
                                    <th class="text-right">S/.{{ number_format($pedido->pagos->sum('monto'), 2) }}</th>
                                    <th colspan="2"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif


    <div class="row mt-3">
        <div class="col-12">
            <a href="{{ url()->previous() }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i>
                @lang('common.back')
            </a>
            @can('anular pedidos')
                <a href="{{ route('caja.editar-pedido-pagado', $pedido) }}" class="btn btn-warning">
                    <i class="fas fa-edit mr-1"></i>
                    @lang('caja.edit_correct_order')
                </a>
            @endcan
        </div>
    </div>
@endsection
