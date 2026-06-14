@extends('layouts.app')

@section('title')
    @lang('categorias.title')
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush
@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('categorias.list_title')</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalCategoriaForm"
                    id="btnNuevaCategoria">
                    <i class="fas fa-plus mr-1"></i>
                    @lang('categorias.new_category')
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="p-3">
                <form method="GET" action="{{ route('categorias.index') }}" class="mb-3" id="filtrosForm">
                    <div class="row mb-3">
                        <div class="col-md-4 mb-2">
                            <input type="text" class="form-control auto-submit" name="search"
                                placeholder="@lang('common.search_by_name_description')" value="{{ request('search') }}">
                        </div>

                        <div class="col-md-3 mb-2">
                            <select class="form-control auto-submit" name="estado">
                                <option value="">@lang('caja.all_states')</option>
                                <option value="activa" {{ request('estado') === 'activa' ? 'selected' : '' }}>
                                    @lang('caja.active_plural')</option>
                                <option value="inactiva" {{ request('estado') === 'inactiva' ? 'selected' : '' }}>
                                    @lang('caja.inactive_plural')</option>
                            </select>
                        </div>

                        <div class="col-md-3 mb-2">
                            <a href="{{ route('categorias.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i> @lang('caja.clear_label')
                            </a>
                        </div>
                    </div>

                    <input type="hidden" name="orden" value="{{ request('orden', 'orden') }}">
                    <input type="hidden" name="direccion" value="{{ request('direccion', 'asc') }}">
                </form>

                <div id="tablaContainer">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>
                                        <a
                                            href="{{ route('categorias.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'id', 'direccion' => request('orden') === 'id' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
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
                                            href="{{ route('categorias.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'nombre', 'direccion' => request('orden') === 'nombre' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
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
                                    <th>@lang('categorias.description')</th>
                                    <th>
                                        <a
                                            href="{{ route('categorias.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'orden', 'direccion' => request('orden') === 'orden' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('categorias.order')
                                            @if (request('orden') === 'orden')
                                                @if (request('direccion') === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>@lang('categorias.products')</th>
                                    <th>@lang('common.status')</th>
                                    <th>@lang('productos.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($categorias as $categoria)
                                    <tr>
                                        <td>{{ $categoria->id }}</td>
                                        <td>{{ $categoria->nombre }}</td>
                                        <td>{{ $categoria->descripcion ?? '-' }}</td>
                                        <td>{{ $categoria->orden }}</td>
                                        <td>
                                            <span class="badge badge-info">{{ $categoria->productos_count }}</span>
                                        </td>
                                        <td>
                                            @if ($categoria->activa)
                                                <span class="badge badge-success">@lang('common.active')</span>
                                            @else
                                                <span class="badge badge-danger">@lang('common.inactive')</span>
                                            @endif
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-info btn-editar-categoria"
                                                data-categoria-id="{{ $categoria->id }}"
                                                data-categoria-nombre="{{ $categoria->nombre }}"
                                                data-categoria-descripcion="{{ $categoria->descripcion ?? '' }}"
                                                data-categoria-orden="{{ $categoria->orden }}"
                                                data-categoria-activa="{{ $categoria->activa ? '1' : '0' }}">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form action="{{ route('categorias.destroy', $categoria) }}" method="POST"
                                                style="display: inline-block;"
                                                onsubmit="return confirm('{{ __('categorias.delete_confirm') }}')">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center">
                                            <p class="text-muted">@lang('categorias.no_categories')</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $categorias->links() }}
                </div>
            </div>
        </div>
    </div>

    @include('categorias.partials.modal-form')
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush

@push('scripts')
    @include('categorias.partials.modal-scripts')
@endpush
