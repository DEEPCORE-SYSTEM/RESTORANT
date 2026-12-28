@extends('layouts.app')

@section('title')
    @lang('perfil.edit_profile')
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-user-edit mr-2"></i>
                        @lang('perfil.edit_profile')
                    </h3>
                </div>
                <form action="{{ route('perfil.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="form-group">
                            <label for="name">@lang('productos.name') *</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name"
                                name="name" value="{{ old('name', $user->name) }}" required>
                            @error('name')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="email">@lang('usuarios.email') *</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email"
                                name="email" value="{{ old('email', $user->email) }}" required>
                            @error('email')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="current_password">@lang('perfil.current_password')</label>
                            <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                id="current_password" name="current_password" autocomplete="current-password">
                            <small class="form-text text-muted">@lang('perfil.current_password_help')</small>
                            @error('current_password')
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
                            @if ($user->foto)
                                <div class="mb-2">
                                    <img src="{{ asset($user->foto) }}" alt="{{ $user->name }}"
                                        class="img-thumbnail user-avatar-edit">
                                </div>
                            @endif
                            <div class="custom-file">
                                <input type="file" class="custom-file-input @error('foto') is-invalid @enderror" id="foto"
                                    name="foto" accept="image/*" onchange="previewImage(this, 'previewFoto')">
                                <label class="custom-file-label" for="foto">
                                    {{ $user->foto ? __('common.change_photo') : __('common.select_photo') }}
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
                    </div>
                    <div class="card-footer">
                        <a href="{{ route('perfil.show') }}" class="btn btn-default">@lang('caja.cancel')</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save mr-1"></i>
                            @lang('common.save_changes')
                        </button>
                    </div>
                </form>
            </div>
        </div>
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
                    'data-original') || @json(__('common.select_photo'));
            });
        });
    </script>
@endsection

