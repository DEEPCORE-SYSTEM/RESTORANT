@extends('layouts.app')

@section('title')
    @lang('clientes.view_client')
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-user mr-2"></i>
                        @lang('clientes.client_info')
                    </h3>
                    <div class="card-tools">
                        @can('editar clientes')
                            <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-warning btn-sm">
                                <i class="fas fa-edit mr-1"></i>
                                @lang('common.edit')
                            </a>
                        @endcan
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-box mb-3">
                                <span class="info-box-icon bg-info elevation-1">
                                    <i class="fas fa-id-card"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">@lang('clientes.document')</span>
                                    <span class="info-box-number">
                                        <span class="badge badge-info">{{ strtoupper($cliente->tipo_documento) }}</span>
                                        {{ $cliente->numero_documento }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-box mb-3">
                                <span class="info-box-icon bg-success elevation-1">
                                    <i class="fas fa-user"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">@lang('productos.name')</span>
                                    <span class="info-box-number">{{ $cliente->nombre_completo }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <strong>@lang('clientes.email'):</strong>
                            <p class="text-muted">{{ $cliente->email ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong>@lang('clientes.phone'):</strong>
                            <p class="text-muted">{{ $cliente->telefono ?? '-' }}</p>
                        </div>
                    </div>

                    @if ($cliente->direccion)
                        <div class="row">
                            <div class="col-md-12">
                                <strong>@lang('clientes.address'):</strong>
                                <p class="text-muted">{{ $cliente->direccion }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-6">
                            <strong>@lang('common.status'):</strong>
                            <p>
                                @if ($cliente->activo)
                                    <span class="badge badge-success">@lang('common.active')</span>
                                @else
                                    <span class="badge badge-danger">@lang('common.inactive')</span>
                                @endif
                            </p>
                        </div>
                        <div class="col-md-6">
                            <strong>@lang('clientes.type'):</strong>
                            <p>
                                @if ($cliente->razon_social)
                                    <span class="badge badge-secondary">@lang('clientes.type_company')</span>
                                @else
                                    <span class="badge badge-primary">@lang('clientes.type_person')</span>
                                @endif
                            </p>
                        </div>
                    </div>

                    @if ($cliente->total_pedidos > 0)
                        <hr>
                        <h5>
                            <i class="fas fa-receipt mr-2"></i>
                            @lang('clientes.client_orders') ({{ $cliente->total_pedidos }})
                        </h5>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>@lang('caja.id_label')</th>
                                        <th>@lang('caja.table_label_table')</th>
                                        <th>@lang('caja.total_label_table')</th>
                                        <th>@lang('caja.status_label')</th>
                                        <th>@lang('caja.date_label_table')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cliente->pedidos_recientes ?? [] as $pedido)
                                        <tr>
                                            <td>{{ $pedido->id }}</td>
                                            <td>{{ $pedido->mesa->numero ?? '-' }}</td>
                                            <td>S/.{{ number_format($pedido->total, 2) }}</td>
                                            <td>
                                                <span
                                                    class="badge badge-{{ $pedido->estado === 'pagado' ? 'success' : 'warning' }}">
                                                    {{ $pedido->estado_formateado }}
                                                </span>
                                            </td>
                                            <td>{{ $pedido->created_at->format('d/m/Y H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($cliente->total_pedidos > 10)
                            <p class="text-muted small">@lang('caja.showing_last_orders')
                                {{ $cliente->total_pedidos }} @lang('caja.total_orders')</p>
                        @endif
                    @endif
                </div>
                <div class="card-footer">
                    <a href="{{ route('clientes.index') }}" class="btn btn-default">
                        <i class="fas fa-arrow-left mr-1"></i>
                        @lang('common.back')
                    </a>
                    @can('editar clientes')
                        <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-warning">
                            <i class="fas fa-edit mr-1"></i>
                            @lang('common.edit')
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
