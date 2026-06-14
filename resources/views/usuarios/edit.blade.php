@extends('layouts.app')

@section('title')
    @lang('usuarios.edit_user')
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">@lang('usuarios.edit_user'): {{ $usuario->name }}</h3>
        </div>
        <form action="{{ route('usuarios.update', $usuario) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="form-group">
                    <label for="name">@lang('productos.name') *</label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name"
                        name="name" value="{{ old('name', $usuario->name) }}" required>
                    @error('name')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="email">@lang('usuarios.email') *</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email"
                        name="email" value="{{ old('email', $usuario->email) }}" required>
                    @error('email')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">@lang('usuarios.new_password')</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password"
                        name="password">
                    <small class="form-text text-muted">@lang('usuarios.password_leave_blank')</small>
                    @error('password')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation">@lang('usuarios.password_confirmation')</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation">
                </div>

                <div class="form-group">
                    <label for="foto">@lang('usuarios.photo')</label>
                    @if ($usuario->foto)
                        <div class="mb-2">
                            <img src="{{ asset($usuario->foto) }}" alt="{{ $usuario->name }}"
                                style="max-width: 150px; max-height: 150px; border-radius: 50%;" class="img-thumbnail">
                        </div>
                    @endif
                    <div class="custom-file">
                        <input type="file" class="custom-file-input @error('foto') is-invalid @enderror" id="foto"
                            name="foto" accept="image/*" onchange="previewImage(this, 'previewFoto')">
                        <label class="custom-file-label" for="foto">
                            {{ $usuario->foto ? __('common.change_photo') : __('common.select_photo') }}
                        </label>
                        @error('foto')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                    <small class="form-text text-muted">@lang('common.allowed_formats_photo')</small>
                    <div class="mt-2">
                        <img id="previewFoto" src="#" alt="@lang('common.preview')"
                            style="max-width: 150px; max-height: 150px; display: none; border-radius: 50%;"
                            class="img-thumbnail">
                    </div>
                </div>

                <div class="form-group">
                    <label for="role_id">@lang('usuarios.role') *</label>
                    <select class="form-control @error('role_id') is-invalid @enderror" id="role_id" name="role_id"
                        required>
                        <option value="">@lang('common.select_role')</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}"
                                {{ old('role_id', $usuario->primer_rol_id ?? null) == $role->id ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('role_id')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="activo" name="activo" value="1"
                            {{ old('activo', $usuario->activo) ? 'checked' : '' }}>
                        <label class="form-check-label" for="activo">
                            @lang('common.active')
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <a href="{{ route('usuarios.index') }}" class="btn btn-default">@lang('caja.cancel')</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i>
                    @lang('common.update')
                </button>
            </div>
        </form>
    </div>
@endsection

@section('scripts')
    <script>
        function previewImage(input, previewId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById(previewId).src = e.target.result;
                    document.getElementById(previewId).style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }


        document.querySelectorAll('.custom-file-input').forEach(function(input) {
            input.addEventListener('change', function() {
                const label = this.nextElementSibling;
                label.textContent = this.files[0] ? this.files[0].name : label.getAttribute(
                    'data-original') || '@lang('common.select_photo')';
            });
        });
    </script>
@endsection
