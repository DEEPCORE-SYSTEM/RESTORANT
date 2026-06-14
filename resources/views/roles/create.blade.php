@extends('layouts.app')

@section('title')
    @lang('common.new_role')
@endsection

@section('content')
    <div class="card">
        <div class="card-header bg-primary">
            <h3 class="card-title text-white">
                <i class="fas fa-plus mr-2"></i>
                @lang('roles.new_role')
            </h3>
        </div>
        <form action="{{ route('usuarios.roles.store') }}" method="POST">
            @csrf
            <div class="card-body">
                <div class="form-group">
                    <label for="name">@lang('roles.role_name') <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name"
                        name="name" value="{{ old('name') }}" placeholder="@lang('common.role_example')" required>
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
                                            value="{{ $permiso->id }}" id="permiso{{ $permiso->id }}">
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
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i>
                    @lang('common.save')
                </button>
                <a href="{{ route('usuarios.roles.index') }}" class="btn btn-secondary">
                    <i class="fas fa-times mr-1"></i>
                    @lang('caja.cancel')
                </a>
            </div>
        </form>
    </div>
@endsection
