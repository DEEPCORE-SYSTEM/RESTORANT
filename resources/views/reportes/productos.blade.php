@extends('layouts.app')

@section('title')
    @lang('reportes.products_report')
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
                    <form method="GET" action="{{ route('reportes.productos') }}" class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="fecha_inicio">@lang('common.start_date')</label>
                                <input type="date" name="fecha_inicio" id="fecha_inicio" value="{{ $fechaInicio }}"
                                    class="form-control">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="fecha_fin">@lang('common.end_date')</label>
                                <input type="date" name="fecha_fin" id="fecha_fin" value="{{ $fechaFin }}"
                                    class="form-control">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-success btn-block">
                                    <i class="fas fa-search mr-2"></i>@lang('common.search')
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-utensils mr-2"></i>
                        @lang('reportes.top_selling_products')
                    </h3>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>@lang('productos.name')</th>
                                <th class="text-center">@lang('reportes.quantity_sold')</th>
                                <th class="text-right">@lang('reportes.total_revenue')</th>
                                <th class="text-right">@lang('reportes.average_price')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($productos as $index => $producto)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <strong>{{ $producto->producto->nombre }}</strong>
                                        <br>
                                        <small
                                            class="text-muted">{{ $producto->producto->categoria->nombre ?? __('common.no_category_lower') }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-primary badge-lg">{{ $producto->total_vendido }}</span>
                                    </td>
                                    <td class="text-right font-weight-bold">
                                        S/.{{ number_format($producto->total_ingresos, 2) }}
                                    </td>
                                    <td class="text-right">
                                        S/.{{ number_format($producto->total_ingresos / max($producto->total_vendido, 1), 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        <i class="fas fa-inbox mr-2"></i>
                                        No hay productos vendidos en el rango de fechas seleccionado
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
