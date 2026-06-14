@extends('layouts.app')

@section('title')
    @lang('productos.title')
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('productos.list_title')</h3>
            <div class="card-tools">
                <a href="{{ route('productos.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus mr-1"></i>@lang('productos.new_product')
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="p-3">
                <form method="GET" action="{{ route('productos.index') }}" class="mb-3" id="filtrosForm">
                    <div class="row mb-3">
                        <div class="col-md-4 mb-2">
                            <input type="text" class="form-control auto-submit" name="search"
                                placeholder="@lang('productos.search_placeholder')" value="{{ $search }}">
                        </div>

                        <div class="col-md-3 mb-2">
                            <select class="form-control auto-submit" name="categoria_id">
                                <option value="">@lang('productos.all_categories')</option>
                                @foreach ($categorias as $cat)
                                    <option value="{{ $cat->id }}" @selected($categoriaId == $cat->id)>{{ $cat->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2 mb-2">
                            <select class="form-control auto-submit" name="estado_activo">
                                <option value="">@lang('productos.active_inactive')</option>
                                <option value="activo" @selected($estadoActivo === 'activo')>@lang('productos.actives')</option>
                                <option value="inactivo" @selected($estadoActivo === 'inactivo')>@lang('productos.inactives')</option>
                            </select>
                        </div>

                        <div class="col-md-2 mb-2">
                            <select class="form-control auto-submit" name="estado_disponible">
                                <option value="">@lang('productos.availability')</option>
                                <option value="disponible" @selected($estadoDisponible === 'disponible')>@lang('productos.available')</option>
                                <option value="no_disponible" @selected($estadoDisponible === 'no_disponible')>@lang('productos.not_available')
                                </option>
                            </select>
                        </div>

                        <div class="col-md-2 mb-2">
                            <select class="form-control auto-submit" name="es_para_venta">
                                <option value="">@lang('productos.is_for_sale')</option>
                                <option value="1" @selected($esParaVenta === '1')>@lang('common.yes')</option>
                                <option value="0" @selected($esParaVenta === '0')>@lang('common.no')</option>
                            </select>
                        </div>

                        <div class="col-md-2 mb-2">
                            <select class="form-control auto-submit" name="controlar_stock">
                                <option value="">@lang('productos.stock_control_question')</option>
                                <option value="1" @selected($controlarStock === '1')>@lang('productos.controls')</option>
                                <option value="0" @selected($controlarStock === '0')>@lang('productos.not_controls')</option>
                            </select>
                        </div>

                        <div class="col-md-2 mb-2">
                            <a href="{{ route('productos.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                    </div>

                    <input type="hidden" name="orden" value="{{ $orden }}">
                    <input type="hidden" name="direccion" value="{{ $direccion }}">
                </form>

                <div id="tablaContainer">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>@lang('productos.image')</th>
                                    <th>
                                        <a
                                            href="{{ route('productos.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'id', 'direccion' => $orden === 'id' && $direccion === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('productos.id')
                                            @if ($orden === 'id')
                                                @if ($direccion === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>
                                        <a
                                            href="{{ route('productos.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'nombre', 'direccion' => $orden === 'nombre' && $direccion === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('productos.name')
                                            @if ($orden === 'nombre')
                                                @if ($direccion === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>
                                        <a
                                            href="{{ route('productos.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'categoria_id', 'direccion' => $orden === 'categoria_id' && $direccion === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('productos.category')
                                            @if ($orden === 'categoria_id')
                                                @if ($direccion === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>
                                        <a
                                            href="{{ route('productos.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'precio', 'direccion' => $orden === 'precio' && $direccion === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('productos.price')
                                            @if ($orden === 'precio')
                                                @if ($direccion === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>
                                        <a
                                            href="{{ route('productos.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'tiempo_preparacion', 'direccion' => $orden === 'tiempo_preparacion' && $direccion === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('productos.prep')
                                            @if ($orden === 'tiempo_preparacion')
                                                @if ($direccion === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>@lang('productos.state')</th>
                                    <th>@lang('productos.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($productos as $producto)
                                    <tr>
                                        <td>
                                            @if ($producto->imagen)
                                                <img src="{{ str_starts_with($producto->imagen, 'data:') ? $producto->imagen : asset($producto->imagen) }}"
                                                    style="width:60px;height:60px;object-fit:cover;border-radius:5px;"
                                                    loading="lazy" fetchpriority="low"
                                                    onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'60\' height=\'60\'%3E%3Crect fill=\'%23ddd\' width=\'60\' height=\'60\'/%3E%3Ctext fill=\'%23999\' font-family=\'sans-serif\' font-size=\'10\' dy=\'10.5\' font-weight=\'bold\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\'%3ENo img%3C/text%3E%3C/svg%3E';">
                                            @else
                                                <div
                                                    style="width:60px;height:60px;background:#eee;border-radius:5px;display:flex;align-items:center;justify-content:center;">
                                                    <i class="fas fa-image text-muted"></i>
                                                </div>
                                            @endif
                                        </td>
                                        <td>{{ $producto->id }}</td>
                                        <td>{{ $producto->nombre }}</td>
                                        <td>
                                            <span class="badge badge-info">
                                                {{ $producto->categoria->nombre ?? '-' }}
                                            </span>
                                        </td>
                                        <td>S/. {{ number_format($producto->precio, 2) }}</td>
                                        <td>{{ $producto->tiempo_preparacion }} @lang('caja.minutes_short')</td>
                                        <td>
                                            @if ($producto->activo && $producto->disponible)
                                                <span class="badge badge-success">@lang('productos.available')</span>
                                            @elseif ($producto->activo && !$producto->disponible)
                                                <span class="badge badge-warning">@lang('productos.not_available')</span>
                                            @else
                                                <span class="badge badge-danger">@lang('productos.inactive_label')</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('productos.edit', $producto) }}" class="btn btn-info btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('productos.destroy', $producto) }}" method="POST"
                                                style="display:inline-block"
                                                onsubmit="return confirm('@lang('productos.delete_confirm')')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center">
                                            <p class="text-muted">@lang('productos.no_products')</p>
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
