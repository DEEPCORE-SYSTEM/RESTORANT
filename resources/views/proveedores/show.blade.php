@extends('layouts.app')

@section('title')
    @lang('proveedores.view_proveedor')
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-truck mr-2"></i>
                        @lang('proveedores.proveedor_info')
                    </h3>
                    <div class="card-tools">
                        @can('editar proveedores')
                            <a href="{{ route('proveedores.edit', $proveedor) }}" class="btn btn-warning btn-sm">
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
                                    <span class="info-box-text">@lang('proveedores.document')</span>
                                    <span class="info-box-number">
                                        <span class="badge badge-info">{{ strtoupper($proveedor->tipo_documento) }}</span>
                                        {{ $proveedor->numero_documento }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-box mb-3">
                                <span class="info-box-icon bg-success elevation-1">
                                    <i class="fas fa-truck"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">@lang('productos.name')</span>
                                    <span class="info-box-number">{{ $proveedor->nombre_completo }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <strong>@lang('proveedores.email'):</strong>
                            <p class="text-muted">{{ $proveedor->email ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <strong>@lang('proveedores.phone'):</strong>
                            <p class="text-muted">{{ $proveedor->telefono ?? '-' }}</p>
                        </div>
                    </div>

                    @if ($proveedor->contacto)
                        <div class="row">
                            <div class="col-md-6">
                                <strong>@lang('proveedores.contact'):</strong>
                                <p class="text-muted">{{ $proveedor->contacto }}</p>
                            </div>
                        </div>
                    @endif

                    @if ($proveedor->direccion)
                        <div class="row">
                            <div class="col-md-12">
                                <strong>@lang('proveedores.address'):</strong>
                                <p class="text-muted">{{ $proveedor->direccion }}</p>
                            </div>
                        </div>
                    @endif

                    @if ($proveedor->observaciones)
                        <div class="row">
                            <div class="col-md-12">
                                <strong>@lang('proveedores.observations'):</strong>
                                <p class="text-muted">{{ $proveedor->observaciones }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-6">
                            <strong>@lang('common.status'):</strong>
                            <p>
                                @if ($proveedor->activo)
                                    <span class="badge badge-success">@lang('common.active')</span>
                                @else
                                    <span class="badge badge-danger">@lang('common.inactive')</span>
                                @endif
                            </p>
                        </div>
                        <div class="col-md-6">
                            <strong>@lang('proveedores.type'):</strong>
                            <p>
                                @if ($proveedor->razon_social)
                                    <span class="badge badge-secondary">@lang('proveedores.type_company')</span>
                                @else
                                    <span class="badge badge-primary">@lang('proveedores.type_person')</span>
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('proveedores.index') }}" class="btn btn-default">
                        <i class="fas fa-arrow-left mr-1"></i>
                        @lang('common.back')
                    </a>
                    @can('editar proveedores')
                        <a href="{{ route('proveedores.edit', $proveedor) }}" class="btn btn-warning">
                            <i class="fas fa-edit mr-1"></i>
                            @lang('common.edit')
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
