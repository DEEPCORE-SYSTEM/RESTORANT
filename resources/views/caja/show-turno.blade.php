@extends('layouts.app')

@section('title')
    @lang('caja.shift_detail') #{{ $turnoCaja->id }}
@endsection

@section('content')

    <div class="row mb-3">
        <div class="col-md-3">
            <div class="info-box">
                <span class="info-box-icon bg-info elevation-1">
                    <i class="fas fa-user"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">@lang('gastos.cashier_info')</span>
                    <span class="info-box-number">{{ $turnoCaja->cajero->name ?? __('common.not_available') }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="info-box">
                <span class="info-box-icon bg-primary elevation-1">
                    <i class="fas fa-dollar-sign"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">@lang('caja.opening_amount')</span>
                    <span class="info-box-number">S/.{{ number_format($turnoCaja->monto_apertura, 2) }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="info-box">
                <span class="info-box-icon bg-success elevation-1">
                    <i class="fas fa-cash-register"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">@lang('caja.total_sales')</span>
                    <span class="info-box-number">S/.{{ number_format($totalVentas, 2) }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="info-box">
                <span class="info-box-icon bg-warning elevation-1">
                    <i class="fas fa-receipt"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">@lang('caja.total_orders')</span>
                    <span class="info-box-number">{{ $totalPedidos }}</span>
                </div>
            </div>
        </div>
    </div>


    <div class="row mb-3">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-calendar-alt mr-2"></i>
                        @lang('caja.shift_info')
                    </h5>
                    <table class="table table-sm">
                        <tr>
                            <th width="40%">@lang('common.status'):</th>
                            <td>
                                @if ($turnoCaja->estado === 'abierta')
                                    <span class="badge badge-success">@lang('caja.open')</span>
                                @else
                                    <span class="badge badge-secondary">@lang('caja.closed')</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>@lang('caja.opening_date'):</th>
                            <td>{{ $turnoCaja->fecha_apertura->format('d/m/Y H:i:s') }}</td>
                        </tr>
                        @if ($turnoCaja->fecha_cierre)
                            <tr>
                                <th>@lang('caja.closing_date'):</th>
                                <td>{{ $turnoCaja->fecha_cierre->format('d/m/Y H:i:s') }}</td>
                            </tr>
                        @endif
                        @if ($turnoCaja->monto_cierre)
                            <tr>
                                <th>@lang('caja.close_amount'):</th>
                                <td><strong>S/.{{ number_format($turnoCaja->monto_cierre, 2) }}</strong></td>
                            </tr>
                            <tr>
                                <th>@lang('caja.expected_amount'):</th>
                                <td><strong>S/.{{ number_format($montoEsperado, 2) }}</strong></td>
                            </tr>
                            <tr>
                                <th>@lang('caja.difference_label')</th>
                                <td>
                                    @if ($turnoCaja->diferencia == 0)
                                        <span class="badge badge-success">S/.0.00</span>
                                    @elseif($turnoCaja->diferencia > 0)
                                        <span
                                            class="badge badge-warning">+S/.{{ number_format($turnoCaja->diferencia, 2) }}</span>
                                    @else
                                        <span
                                            class="badge badge-danger">S/.{{ number_format($turnoCaja->diferencia, 2) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-money-bill-wave mr-2"></i>
                        @lang('caja.sales_by_payment_method')
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>@lang('caja.method_label')</th>
                                    <th class="text-right">@lang('caja.total_label_table_colon')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($ventasPorMetodo as $venta)
                                    <tr>
                                        <td>{{ ucfirst(str_replace('_', ' ', $venta->metodo_pago)) }}</td>
                                        <td class="text-right"><strong>S/.{{ number_format($venta->total, 2) }}</strong>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center text-muted">@lang('common.no_sales_registered')</td>
                                    </tr>
                                @endforelse
                                <tr class="bg-light">
                                    <th>@lang('caja.total_general')</th>
                                    <th class="text-right">S/.{{ number_format($totalVentas, 2) }}</th>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>


    @if ($turnoCaja->observaciones_apertura || $turnoCaja->observaciones_cierre)
        <div class="row mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="fas fa-comments mr-2"></i>
                            @lang('caja.observations')
                        </h5>
                        @if ($turnoCaja->observaciones_apertura)
                            <div class="mb-2">
                                <strong>@lang('caja.opening_label')</strong>
                                <p class="mb-0">{{ $turnoCaja->observaciones_apertura }}</p>
                            </div>
                        @endif
                        @if ($turnoCaja->observaciones_cierre)
                            <div>
                                <strong>@lang('caja.closing_label')</strong>
                                <p class="mb-0">{{ $turnoCaja->observaciones_cierre }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif


    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-shopping-cart mr-2"></i>
                        @lang('caja.sales_list') ({{ $turnoCaja->total_pedidos ?? $pedidos->count() }})
                    </h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>@lang('caja.date_label_table')</th>
                                <th>@lang('common.table_type')</th>
                                <th>@lang('common.client_label')</th>
                                <th>@lang('caja.waiter_label')</th>
                                <th class="text-right">@lang('caja.subtotal_label_colon')</th>
                                <th class="text-right">@lang('caja.tax_label_colon')</th>
                                <th class="text-right">@lang('common.discount')</th>
                                <th class="text-right">@lang('common.total')</th>
                                <th>@lang('caja.payment_method_table')</th>
                                <th>@lang('caja.actions_table')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pedidos as $pedido)
                                <tr>
                                    <td><strong>#{{ $pedido->id }}</strong></td>
                                    <td>{{ $pedido->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        @if ($pedido->mesa)
                                            <span class="badge badge-info">@lang('common.table')
                                                {{ $pedido->mesa->numero }}</span>
                                        @else
                                            <span class="badge badge-secondary">@lang('common.takeout')</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($pedido->cliente)
                                            {{ $pedido->cliente->nombre ?? $pedido->cliente->razon_social }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $pedido->mesero->name ?? __('common.not_available') }}</td>
                                    <td class="text-right">S/.{{ number_format($pedido->subtotal, 2) }}</td>
                                    <td class="text-right">S/.{{ number_format($pedido->impuesto, 2) }}</td>
                                    <td class="text-right text-danger">-S/.{{ number_format($pedido->descuento, 2) }}</td>
                                    <td class="text-right font-weight-bold">S/.{{ number_format($pedido->total, 2) }}</td>
                                    <td>
                                        @if ($pedido->pago_turno)
                                            <span class="badge badge-primary">
                                                {{ ucfirst(str_replace('_', ' ', $pedido->pago_turno->metodo_pago)) }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            @can('ver caja')
                                                <a href="{{ route('caja.ver-pedido', $pedido) }}" class="btn btn-sm btn-info"
                                                    title="@lang('caja.view_detail')">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            @endcan
                                            @can('corregir pedidos pagados')
                                                <a href="{{ route('caja.editar-pedido-pagado', $pedido) }}"
                                                    class="btn btn-sm btn-warning" title="@lang('common.edit_correct')">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            @endcan
                                            @can('ver caja')
                                                <a href="{{ route('caja.ticket', $pedido) }}" target="_blank"
                                                    class="btn btn-sm btn-secondary" title="@lang('caja.print_receipt')">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center py-4">
                                        <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                        <p class="text-muted">@lang('caja.no_sales_in_shift')</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="bg-light">
                                <th colspan="5" class="text-right">@lang('caja.totals_label')</th>
                                <th class="text-right">S/.{{ number_format($pedidos->sum('subtotal'), 2) }}</th>
                                <th class="text-right">S/.{{ number_format($pedidos->sum('impuesto'), 2) }}</th>
                                <th class="text-right text-danger">-S/.{{ number_format($pedidos->sum('descuento'), 2) }}
                                </th>
                                <th class="text-right font-weight-bold">S/.{{ number_format($pedidos->sum('total'), 2) }}
                                </th>
                                <th></th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <a href="{{ route('caja.historial') }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i>
                @lang('caja.back_to_history')
            </a>
        </div>
    </div>
@endsection
