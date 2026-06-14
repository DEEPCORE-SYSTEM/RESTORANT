@extends('layouts.app')

@section('title')
    @lang('roles.title')
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('roles.list_title')</h3>
            <div class="card-tools">
                @can('crear usuarios')
                    <a href="{{ route('usuarios.roles.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus mr-1"></i>
                        @lang('roles.new_role')
                    </a>
                @endcan
            </div>
        </div>
        <div class="card-body">
            <div class="p-3">
                <form method="GET" action="{{ route('usuarios.roles.index') }}" class="mb-3" id="filtrosForm">
                    <div class="row mb-3">
                        <div class="col-md-4 mb-2">
                            <input type="text" class="form-control auto-submit" name="search"
                                placeholder="@lang('common.search_by_role_name')" value="{{ request('search') }}">
                        </div>

                        <div class="col-md-3 mb-2">
                            <a href="{{ route('usuarios.roles.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i> @lang('caja.clear_label')
                            </a>
                        </div>
                    </div>

                    <input type="hidden" name="orden" value="{{ request('orden', 'name') }}">
                    <input type="hidden" name="direccion" value="{{ request('direccion', 'asc') }}">
                </form>

                <div id="tablaContainer">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>
                                        <a
                                            href="{{ route('usuarios.roles.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'id', 'direccion' => request('orden') === 'id' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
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
                                            href="{{ route('usuarios.roles.index', array_merge(request()->except(['orden', 'direccion']), ['orden' => 'name', 'direccion' => request('orden') === 'name' && request('direccion') === 'asc' ? 'desc' : 'asc'])) }}">
                                            @lang('productos.name')
                                            @if (request('orden') === 'name')
                                                @if (request('direccion') === 'asc')
                                                    ↑
                                                @else
                                                    ↓
                                                @endif
                                            @endif
                                        </a>
                                    </th>
                                    <th>@lang('roles.permissions')</th>
                                    <th>@lang('roles.users')</th>
                                    <th>@lang('productos.actions')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($roles as $rol)
                                    <tr>
                                        <td>{{ $rol->id }}</td>
                                        <td>
                                            <span class="badge badge-info"
                                                style="font-size: 0.9rem;">{{ ucfirst($rol->name) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge-secondary">{{ $rol->permissions_count }}
                                                @lang('roles.permissions_count')</span>
                                            @if ($rol->permissions_count > 0)
                                                <button type="button" class="btn btn-xs btn-info ml-1" data-toggle="modal"
                                                    data-target="#modalPermisos{{ $rol->id }}">
                                                    <i class="fas fa-eye"></i> @lang('roles.view')
                                                </button>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge badge-primary">{{ $rol->users_count }}
                                                @lang('menu.users')</span>
                                        </td>
                                        <td>
                                            @can('editar usuarios')
                                                <a href="{{ route('usuarios.roles.edit', $rol) }}" class="btn btn-sm btn-info">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            @endcan
                                            @can('eliminar usuarios')
                                                @if (($rol->users_count ?? 0) === 0)
                                                    <form action="{{ route('usuarios.roles.destroy', $rol) }}" method="POST"
                                                        style="display: inline-block;"
                                                        onsubmit="return window.customConfirm ? window.customConfirm('{{ __('roles.delete_confirm') }}').then(r => r) : confirm('{{ __('roles.delete_confirm') }}')">
                                                        @csrf
                                                        @method('DELETE')
                                                    </form>
                                                @else
                                                    <button type="button" class="btn btn-sm btn-danger" disabled
                                                        title="@lang('common.cannot_delete_role')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                @endif
                                            @endcan
                                        </td>
                                    </tr>

                                    <div class="modal fade" id="modalPermisos{{ $rol->id }}" tabindex="-1"
                                        role="dialog">
                                        <div class="modal-dialog modal-lg" role="document">
                                            <div class="modal-content">
                                                <div class="modal-header bg-info">
                                                    <h5 class="modal-title text-white">
                                                        <i class="fas fa-shield-alt mr-2"></i>
                                                        @lang('roles.permissions'): {{ ucfirst($rol->name) }}
                                                    </h5>
                                                    <button type="button" class="close text-white" data-dismiss="modal">
                                                        <span>&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    @if ($rol->permissions_count > 0)
                                                        <div class="row">
                                                            @foreach ($rol->permissions as $permiso)
                                                                <div class="col-md-6 mb-2">
                                                                    <span class="badge badge-success">
                                                                        <i class="fas fa-check-circle mr-1"></i>
                                                                        {{ ucfirst($permiso->name) }}
                                                                    </span>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <p class="text-muted text-center">@lang('roles.no_permissions')</p>
                                                    @endif
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary"
                                                        data-dismiss="modal">@lang('common.close')</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center">
                                            <p class="text-muted">@lang('roles.no_roles')</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $roles->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/auto-submit-form.js') }}"></script>
@endpush
