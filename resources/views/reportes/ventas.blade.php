@extends('layouts.app')

@section('title')
    @lang('reportes.sales_report')
@endsection

@section('content')
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-filter mr-2"></i>
                        @lang('common.filters')
                    </h3>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('reportes.ventas') }}" class="row" id="reportes-ventas-form">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="fecha_inicio">@lang('common.start_date')</label>
                                <input type="date" name="fecha_inicio" id="fecha_inicio" value="{{ $fechaInicio }}"
                                    class="form-control">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="fecha_fin">@lang('common.end_date')</label>
                                <input type="date" name="fecha_fin" id="fecha_fin" value="{{ $fechaFin }}"
                                    class="form-control">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="search">@lang('common.search')</label>
                                <input type="text" name="search" id="reportes-ventas-search"
                                    value="{{ request('search') }}" class="form-control" placeholder="@lang('common.search_example')"
                                    autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-search mr-2"></i>@lang('common.search')
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-6">
            <div class="info-box">
                <span class="info-box-icon bg-success elevation-1">
                    <i class="fas fa-dollar-sign"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">@lang('reportes.total_sales')</span>
                    <span class="info-box-number">S/.{{ number_format($totalVentas, 2) }}</span>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="info-box">
                <span class="info-box-icon bg-info elevation-1">
                    <i class="fas fa-shopping-cart"></i>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text">@lang('reportes.total_orders')</span>
                    <span class="info-box-number">{{ $totalPedidos }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-list mr-2"></i>
                        @lang('reportes.sales_list')
                    </h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>@lang('common.date')</th>
                                <th>@lang('common.table')</th>
                                <th>@lang('caja.waiter')</th>
                                <th class="text-right">@lang('common.subtotal')</th>
                                <th class="text-right">@lang('reportes.tax')</th>
                                <th class="text-right">@lang('common.discount')</th>
                                <th class="text-right">@lang('common.total')</th>
                                <th>@lang('productos.actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ventas as $venta)
                                <tr>
                                    <td>{{ $venta->id }}</td>
                                    <td>{{ $venta->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        @if ($venta->mesa)
                                            <span class="badge badge-info">@lang('common.table')
                                                {{ $venta->mesa->numero }}</span>
                                        @else
                                            <span class="badge badge-secondary">@lang('common.takeout')</span>
                                        @endif
                                    </td>
                                    <td>{{ $venta->mesero->name ?? __('common.not_available') }}</td>
                                    <td class="text-right">S/.{{ number_format($venta->subtotal, 2) }}</td>
                                    <td class="text-right">S/.{{ number_format($venta->impuesto, 2) }}</td>
                                    <td class="text-right text-danger">-S/.{{ number_format($venta->descuento, 2) }}</td>
                                    <td class="text-right font-weight-bold">S/.{{ number_format($venta->total, 2) }}</td>
                                    <td>
                                        @can('ver caja')
                                            <a href="{{ route('caja.ticket', $venta) }}" target="_blank"
                                                class="btn btn-xs btn-secondary" title="@lang('caja.print_receipt')">
                                                <i class="fas fa-print"></i>
                                            </a>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted">
                                        <i class="fas fa-inbox mr-2"></i>
                                        @lang('reportes.no_sales_in_range')
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($ventas->count() > 0)
                    <div class="card-footer">
                        <div class="row">
                            <div class="col-md-12 text-right">
                                <strong>@lang('common.total'): S/.{{ number_format($totalVentas, 2) }}</strong>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            var $form = $('#reportes-ventas-form');
            var $input = $('#reportes-ventas-search');
            var $tbody = $('.card-body table tbody');

            $input.on('input', function() {
                var term = $(this).val().toLowerCase();

                $tbody.find('tr').each(function() {
                    var text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(term) !== -1);
                });
            });

            $input.on('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                }
            });
        });
    </script>
@endpush
