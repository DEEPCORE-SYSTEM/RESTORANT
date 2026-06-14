@extends('layouts.app')

@section('title')
    @lang('roles.edit_role')
@endsection

@section('content')
    <div class="card">
        <div class="card-header bg-info">
            <h3 class="card-title text-white">
                <i class="fas fa-edit mr-2"></i>
                @lang('roles.edit_role'): {{ ucfirst($role->name) }}
            </h3>
        </div>
        <form action="{{ route('usuarios.roles.update', $role) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="form-group">
                    <label for="name">@lang('roles.role_name') <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name"
                        name="name" value="{{ old('name', $role->name) }}" placeholder="@lang('common.role_example')" required>
                    @error('name')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                    @enderror
                    <small class="form-text text-muted">@lang('caja.role_name_must_be_unique')
                        espacios)</small>
                </div>

                <div class="form-group">
                    <label>@lang('roles.permissions')</label>
                    <div class="border rounded p-3" style="max-height: 400px; overflow-y: auto;">
                        <div class="row">
                            @foreach ($permisos as $permiso)
                                <div class="col-md-6 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permissions[]"
                                            value="{{ $permiso->id }}" id="permiso{{ $permiso->id }}"
                                            {{ in_array($permiso->id, $rolPermisos) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="permiso{{ $permiso->id }}">
                                            {{ ucfirst($permiso->name) }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <small class="form-text text-muted">@lang('caja.select_permissions')</small>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-2"></i>
                    <strong>@lang('caja.users_with_role')</strong> {{ $role->usuarios_count ?? $usuariosConRol->count() }}
                    @if (($role->usuarios_count ?? $usuariosConRol->count()) > 0)
                        <ul class="mb-0 mt-2">
                            @foreach ($usuariosConRol as $usuario)
                                <li>{{ $usuario->name }} ({{ $usuario->email }})</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i>
                    @lang('common.update')
                </button>
                <a href="{{ route('usuarios.roles.index') }}" class="btn btn-secondary">
                    <i class="fas fa-times mr-1"></i>
                    @lang('caja.cancel')
                </a>
            </div>
        </form>
    </div>
@endsection
