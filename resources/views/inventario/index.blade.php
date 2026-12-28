@extends('layouts.app')

@section('title')
    @lang('inventario.title')
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('inventario.list_title')</h3>
            @can('editar inventario')
                <div class="card-tools">
                    <a href="{{ route('unidades.index') }}" class="btn btn-outline-info btn-sm mr-1">
                        <i class="fas fa-balance-scale mr-1"></i>@lang('menu.units')
                    </a>
                    <a href="{{ route('inventario.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus mr-1"></i>@lang('inventario.new_inventory')
                    </a>
                </div>
            @endcan
        </div>
        <div class="card-body">
            <div class="p-3">
                <form method="GET" action="{{ route('inventario.index') }}" class="mb-3" id="filtrosForm">
                    <div class="row mb-3">
                        <div class="col-md-4 mb-2">
                            <input type="text" class="form-control auto-submit" name="search"
                                placeholder="@lang('common.search_by_name_id')" value="{{ request('search') }}">
                        </div>

                        <div class="col-md-3 mb-2">
                            <select class="form-control auto-submit" name="categoria_id">
                                <option value="">@lang('productos.all_categories')</option>
                                @foreach ($categorias as $cat)
                                    <option value="{{ $cat->id }}"
                                        {{ request('categoria_id') == $cat->id ? 'selected' : '' }}>{{ $cat->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3 mb-2">
                            <select class="form-control auto-submit" name="estado_stock">
                                <option value="">@lang('caja.all_states')</option>
                                <option value="normal" {{ request('estado_stock') === 'normal' ? 'selected' : '' }}>
                                    @lang('caja.normal_stock')</option>
                                <option value="bajo" {{ request('estado_stock') === 'bajo' ? 'selected' : '' }}>
                                    @lang('caja.low_stock')</option>
                                <option value="sin_stock" {{ request('estado_stock') === 'sin_stock' ? 'selected' : '' }}>
                                    @lang('caja.without_stock')</option>
                                <option value="sin_inventario"
                                    {{ request('estado_stock') === 'sin_inventario' ? 'selected' : '' }}>@lang('caja.without_inventory')
                                </option>
                            </select>
                        </div>

                        <div class="col-md-2 mb-2">
                            <a href="{{ route('inventario.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                            </a>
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
                                            href="{{ route('inventario.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'id', 'direccion' => request('orden') === 'id' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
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
                                    <th>
                                        <a
                                            href="{{ route('inventario.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'nombre', 'direccion' => request('orden') === 'nombre' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('inventario.product')
                                            @if (request('orden') === 'nombre')
                                                @if (request('direccion') === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>@lang('inventario.category')</th>
                                    <th>
                                        <a
                                            href="{{ route('inventario.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'stock_actual', 'direccion' => request('orden') === 'stock_actual' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('inventario.current_stock')
                                            @if (request('orden') === 'stock_actual')
                                                @if (request('direccion') === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>@lang('inventario.min_stock')</th>
                                    <th>@lang('inventario.unit')</th>
                                    <th>@lang('common.status')</th>
                                    @can('editar inventario')
                                        <th>@lang('productos.actions')</th>
                                    @endcan
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($productos as $producto)
                                    <tr>
                                        <td>{{ $producto->id }}</td>
                                        <td>{{ $producto->nombre }}</td>
                                        <td>
                                            <span class="badge badge-info">{{ $producto->categoria->nombre }}</span>
                                        </td>
                                        <td>
                                            @if ($producto->inventario)
                                                <span
                                                    class="badge {{ $producto->inventario->stock_actual < $producto->inventario->stock_minimo ? 'badge-danger' : 'badge-success' }}">
                                                    {{ $producto->inventario->stock_actual_formateado }}
                                                </span>
                                            @else
                                                <span class="badge badge-secondary">0</span>
                                            @endif
                                        </td>
                                        <td>
                                            {{ $producto->inventario ? $producto->inventario->stock_minimo_formateado : '0' }}
                                        </td>
                                        <td>
                                            @if ($producto->inventario)
                                                <span class="badge badge-info"
                                                    title="{{ $producto->inventario->permiteDecimales() ? __('unidades.allows_decimals') : __('unidades.integers_only') }}">
                                                    {{ $producto->inventario->unidad_etiqueta }}
                                                </span>
                                            @else
                                                <span class="badge badge-secondary">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($producto->inventario && $producto->inventario->stock_actual < $producto->inventario->stock_minimo)
                                                <span class="badge badge-warning">@lang('caja.low_stock')</span>
                                            @elseif ($producto->inventario && $producto->inventario->stock_actual == 0)
                                                <span class="badge badge-danger">@lang('caja.without_stock')</span>
                                            @elseif ($producto->inventario)
                                                <span class="badge badge-success">@lang('productos.available')</span>
                                            @else
                                                <span class="badge badge-secondary">@lang('caja.without_inventory')</span>
                                            @endif
                                        </td>
                                        @can('editar inventario')
                                            <td>
                                                @if ($producto->inventario)
                                                    <a href="{{ route('inventario.edit', $producto->inventario) }}"
                                                        class="btn btn-info btn-sm">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                @else
                                                    <a href="{{ route('inventario.create', ['producto_id' => $producto->id]) }}"
                                                        class="btn btn-success btn-sm">
                                                        <i class="fas fa-plus"></i>
                                                    </a>
                                                @endif
                                            </td>
                                        @endcan
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ auth()->user()->can('editar inventario') ? '8' : '7' }}"
                                            class="text-center">
                                            <p class="text-muted">@lang('inventario.no_inventory')</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $productos->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush
