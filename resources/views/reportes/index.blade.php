@extends('layouts.app')

@section('title')
    @lang('reportes.title')
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>S/.{{ number_format($ventasHoy, 2) }}</h3>
                    <p>@lang('reportes.sales_today')</p>
                </div>
                <div class="icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <a href="{{ route('reportes.ventas') }}" class="small-box-footer">
                    @lang('reportes.view_details') <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $pedidosHoy }}</h3>
                    <p>@lang('reportes.orders_today')</p>
                </div>
                <div class="icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <a href="{{ route('reportes.ventas') }}" class="small-box-footer">
                    @lang('reportes.view_details') <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ $cancelacionesHoy }}</h3>
                    <p>@lang('reportes.cancellations_today')</p>
                </div>
                <div class="icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <a href="{{ route('reportes.ventas') }}" class="small-box-footer">
                    @lang('reportes.view_details') <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>{{ number_format($pedidosHoy > 0 ? $ventasHoy / $pedidosHoy : 0, 2) }}</h3>
                    <p>@lang('reportes.average_per_order')</p>
                </div>
                <div class="icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <a href="{{ route('reportes.productos') }}" class="small-box-footer">
                    @lang('reportes.view_details') <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-md-6">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-chart-bar mr-2"></i>
                        @lang('reportes.sales_report')
                    </h3>
                </div>
                <div class="card-body">
                    <p class="text-muted">
                        @lang('reportes.sales_report_description')
                    </p>
                    <a href="{{ route('reportes.ventas') }}" class="btn btn-primary btn-block">
                        <i class="fas fa-eye mr-2"></i>
                        @lang('reportes.view_details')
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card card-success card-outline">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-utensils mr-2"></i>
                        @lang('reportes.products_report')
                    </h3>
                </div>
                <div class="card-body">
                    <p class="text-muted">
                        @lang('reportes.products_report_description')
                    </p>
                    <a href="{{ route('reportes.productos') }}" class="btn btn-success btn-block">
                        <i class="fas fa-eye mr-2"></i>
                        @lang('reportes.view_details')
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
