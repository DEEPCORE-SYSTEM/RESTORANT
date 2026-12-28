@extends('layouts.app')

@section('title')
    @lang('clientes.title')
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">
                        <i class="fas fa-user-tie mr-2"></i>
                        @lang('clientes.list_title')
                    </h3>
                    <div class="card-tools">
                        @can('crear clientes')
                            <a href="{{ route('clientes.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus mr-1"></i>
                                @lang('clientes.new_client')
                            </a>
                        @endcan
                    </div>
                </div>
                <div class="card-body">
                    <div class="p-3">
                        <form method="GET" action="{{ route('clientes.index') }}" class="mb-3" id="filtrosForm">
                            <div class="row mb-3">
                                <div class="col-md-3 mb-2">
                                    <input type="text" class="form-control auto-submit" name="search"
                                        placeholder="@lang('common.search_by_name_document_email')" value="{{ request('search') }}">
                                </div>

                                <div class="col-md-2 mb-2">
                                    <select class="form-control auto-submit" name="tipo_documento">
                                        <option value="">@lang('caja.all_label')</option>
                                        <option value="dni" {{ request('tipo_documento') === 'dni' ? 'selected' : '' }}>
                                            @lang('caja.dni')</option>
                                        <option value="ruc" {{ request('tipo_documento') === 'ruc' ? 'selected' : '' }}>
                                            @lang('caja.ruc_label')</option>
                                        <option value="ce" {{ request('tipo_documento') === 'ce' ? 'selected' : '' }}>
                                            @lang('caja.ce')
                                        </option>
                                        <option value="passport"
                                            {{ request('tipo_documento') === 'passport' ? 'selected' : '' }}>
                                            @lang('caja.passport')
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-2 mb-2">
                                    <select class="form-control auto-submit" name="tipo_cliente">
                                        <option value="">@lang('caja.all_label')</option>
                                        <option value="persona"
                                            {{ request('tipo_cliente') === 'persona' ? 'selected' : '' }}>@lang('caja.person')
                                        </option>
                                        <option value="empresa"
                                            {{ request('tipo_cliente') === 'empresa' ? 'selected' : '' }}>@lang('caja.company')
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-2 mb-2">
                                    <select class="form-control auto-submit" name="estado">
                                        <option value="">@lang('caja.all_label')</option>
                                        <option value="activo" {{ request('estado') === 'activo' ? 'selected' : '' }}>
                                            @lang('productos.actives')</option>
                                        <option value="inactivo" {{ request('estado') === 'inactivo' ? 'selected' : '' }}>
                                            @lang('productos.inactives')</option>
                                    </select>
                                </div>

                            </div>

                            <input type="hidden" name="orden" value="{{ request('orden', 'nombre') }}">
                            <input type="hidden" name="direccion" value="{{ request('direccion', 'asc') }}">
                        </form>

                        <div id="tablaContainer">
                            <div class="table-responsive">
                                <table class="table table-hover text-nowrap">
                                    <thead>
                                        <tr>
                                            <th>
                                                <a
                                                    href="{{ route('clientes.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'id', 'direccion' => request('orden') === 'id' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                                    ID
                                                    @if (request('orden') === 'id')
                                                        @if (request('direccion') === 'asc')
                                                            ↑
                                                        @else
                                                            ↓
                                                        @endif
                                                    @endif
                                                </a>
                                            </th>
                                            <th>@lang('clientes.document')</th>
                                            <th>
                                                <a
                                                    href="{{ route('clientes.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'nombre', 'direccion' => request('orden') === 'nombre' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                                    @lang('productos.name')
                                                    @if (request('orden') === 'nombre')
                                                        @if (request('direccion') === 'asc')
                                                            ↑
                                                        @else
                                                            ↓
                                                        @endif
                                                    @endif
                                                </a>
                                            </th>
                                            <th>@lang('clientes.type')</th>
                                            <th>@lang('clientes.email')</th>
                                            <th>@lang('clientes.phone')</th>
                                            <th>@lang('common.status')</th>
                                            <th>@lang('productos.actions')</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($clientes as $cliente)
                                            <tr>
                                                <td>{{ $cliente->id }}</td>
                                                <td>
                                                    <span
                                                        class="badge badge-info">{{ strtoupper($cliente->tipo_documento) }}</span>
                                                    {{ $cliente->numero_documento }}
                                                </td>
                                                <td>
                                                    <strong>{{ $cliente->nombre_completo }}</strong>
                                                    @if ($cliente->razon_social)
                                                        <br><small class="text-muted">{{ $cliente->nombre }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($cliente->razon_social)
                                                        <span class="badge badge-secondary">@lang('clientes.type_company')</span>
                                                    @else
                                                        <span class="badge badge-primary">@lang('clientes.type_person')</span>
                                                    @endif
                                                </td>
                                                <td>{{ $cliente->email ?? '-' }}</td>
                                                <td>{{ $cliente->telefono ?? '-' }}</td>
                                                <td>
                                                    @if ($cliente->activo)
                                                        <span class="badge badge-success">@lang('common.active')</span>
                                                    @else
                                                        <span class="badge badge-danger">@lang('common.inactive')</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="{{ route('clientes.show', $cliente) }}"
                                                            class="btn btn-info btn-sm" title="@lang('common.view')">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        @can('editar clientes')
                                                            <a href="{{ route('clientes.edit', $cliente) }}"
                                                                class="btn btn-warning btn-sm" title="@lang('common.edit')">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                        @endcan
                                                        @can('eliminar clientes')
                                                            <form action="{{ route('clientes.destroy', $cliente) }}"
                                                                method="POST" class="d-inline-block"
                                                                onsubmit="return confirm('{{ __('clientes.delete_confirm') }}')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-danger btn-sm"
                                                                    title="@lang('common.delete')">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        @endcan
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8" class="text-center">
                                                    <p class="text-muted mt-3">@lang('clientes.no_clients')</p>
                                                    @can('crear clientes')
                                                        <a href="{{ route('clientes.create') }}" class="btn btn-primary">
                                                            <i class="fas fa-plus mr-1"></i>
                                                            @lang('clientes.new_client')
                                                        </a>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{ $clientes->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush
