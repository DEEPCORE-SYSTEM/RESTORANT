@extends('layouts.app')

@section('title')
    @lang('proveedores.title')
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">
                        <i class="fas fa-truck mr-2"></i>
                        @lang('proveedores.list_title')
                    </h3>
                    <div class="card-tools">
                        @can('crear proveedores')
                            <a href="{{ route('proveedores.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus mr-1"></i>
                                @lang('proveedores.new_proveedor')
                            </a>
                        @endcan
                    </div>
                </div>
                <div class="card-body">
                    <div class="p-3">
                        <form method="GET" action="{{ route('proveedores.index') }}" class="mb-3" id="filtrosForm">
                            <div class="row mb-3">
                                <div class="col-md-3 mb-2">
                                    <input type="text" class="form-control auto-submit" name="search"
                                        placeholder="@lang('proveedores.search_placeholder')" value="{{ request('search') }}">
                                </div>

                                <div class="col-md-2 mb-2">
                                    <select class="form-control auto-submit" name="tipo_documento">
                                        <option value="">@lang('common.all')</option>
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
                                    <select class="form-control auto-submit" name="tipo_proveedor">
                                        <option value="">@lang('common.all')</option>
                                        <option value="persona"
                                            {{ request('tipo_proveedor') === 'persona' ? 'selected' : '' }}>
                                            @lang('proveedores.type_person')</option>
                                        <option value="empresa"
                                            {{ request('tipo_proveedor') === 'empresa' ? 'selected' : '' }}>
                                            @lang('proveedores.type_company')</option>
                                    </select>
                                </div>

                                <div class="col-md-2 mb-2">
                                    <select class="form-control auto-submit" name="estado">
                                        <option value="">@lang('common.all')</option>
                                        <option value="activo" {{ request('estado') === 'activo' ? 'selected' : '' }}>
                                            @lang('common.active')</option>
                                        <option value="inactivo" {{ request('estado') === 'inactivo' ? 'selected' : '' }}>
                                            @lang('common.inactive')</option>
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
                                                    href="{{ route('proveedores.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'id', 'direccion' => request('orden') === 'id' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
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
                                            <th>@lang('proveedores.document')</th>
                                            <th>
                                                <a
                                                    href="{{ route('proveedores.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'nombre', 'direccion' => request('orden') === 'nombre' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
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
                                            <th>@lang('proveedores.type')</th>
                                            <th>@lang('proveedores.email')</th>
                                            <th>@lang('proveedores.phone')</th>
                                            <th>@lang('proveedores.contact')</th>
                                            <th>@lang('common.status')</th>
                                            <th>@lang('productos.actions')</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($proveedores as $proveedor)
                                            <tr>
                                                <td>{{ $proveedor->id }}</td>
                                                <td>
                                                    <span
                                                        class="badge badge-info">{{ strtoupper($proveedor->tipo_documento) }}</span>
                                                    {{ $proveedor->numero_documento }}
                                                </td>
                                                <td>
                                                    <strong>{{ $proveedor->nombre_completo }}</strong>
                                                    @if ($proveedor->razon_social)
                                                        <br><small class="text-muted">{{ $proveedor->nombre }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($proveedor->razon_social)
                                                        <span class="badge badge-secondary">@lang('proveedores.type_company')</span>
                                                    @else
                                                        <span class="badge badge-primary">@lang('proveedores.type_person')</span>
                                                    @endif
                                                </td>
                                                <td>{{ $proveedor->email ?? '-' }}</td>
                                                <td>{{ $proveedor->telefono ?? '-' }}</td>
                                                <td>{{ $proveedor->contacto ?? '-' }}</td>
                                                <td>
                                                    @if ($proveedor->activo)
                                                        <span class="badge badge-success">@lang('common.active')</span>
                                                    @else
                                                        <span class="badge badge-danger">@lang('common.inactive')</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="{{ route('proveedores.show', $proveedor) }}"
                                                            class="btn btn-info btn-sm" title="@lang('common.view')">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        @can('editar proveedores')
                                                            <a href="{{ route('proveedores.edit', $proveedor) }}"
                                                                class="btn btn-warning btn-sm" title="@lang('common.edit')">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                        @endcan
                                                        @can('eliminar proveedores')
                                                            <form action="{{ route('proveedores.destroy', $proveedor) }}"
                                                                method="POST" style="display: inline-block;"
                                                                onsubmit="return confirm('{{ __('proveedores.delete_confirm') }}')">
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
                                                <td colspan="10" class="text-center">
                                                    <p class="text-muted mt-3">@lang('proveedores.no_proveedores')</p>
                                                    @can('crear proveedores')
                                                        <a href="{{ route('proveedores.create') }}" class="btn btn-primary">
                                                            <i class="fas fa-plus mr-1"></i>
                                                            @lang('proveedores.new_proveedor')
                                                        </a>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{ $proveedores->links() }}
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
