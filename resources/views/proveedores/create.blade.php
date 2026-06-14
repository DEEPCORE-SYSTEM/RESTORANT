@extends('layouts.app')

@section('title')
    @lang('proveedores.new_proveedor')
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-truck-loading mr-2"></i>
                        @lang('proveedores.new_proveedor')
                    </h3>
                </div>
                <form action="{{ route('proveedores.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="tipo_documento">@lang('proveedores.document_type') *</label>
                                    <select name="tipo_documento" id="tipo_documento" class="form-control" required>
                                        <option value="dni" {{ old('tipo_documento') == 'dni' ? 'selected' : '' }}>
                                            @lang('caja.dni')
                                        </option>
                                        <option value="ruc"
                                            {{ old('tipo_documento', 'ruc') == 'ruc' ? 'selected' : '' }}>@lang('caja.ruc_label')
                                        </option>
                                        <option value="ce" {{ old('tipo_documento') == 'ce' ? 'selected' : '' }}>
                                            @lang('caja.foreign_id')
                                        </option>
                                        <option value="passport"
                                            {{ old('tipo_documento') == 'passport' ? 'selected' : '' }}>@lang('caja.passport')
                                        </option>
                                    </select>
                                    @error('tipo_documento')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="numero_documento">@lang('proveedores.document_number') *</label>
                                    <input type="text" name="numero_documento" id="numero_documento"
                                        class="form-control @error('numero_documento') is-invalid @enderror"
                                        value="{{ old('numero_documento') }}" required>
                                    @error('numero_documento')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row" id="persona_fields">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="nombre_persona">@lang('proveedores.full_name') *</label>
                                    <input type="text" name="nombre" id="nombre_persona"
                                        class="form-control @error('nombre') is-invalid @enderror"
                                        value="{{ old('nombre') }}" required>
                                    @error('nombre')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row" id="empresa_fields" style="display: none;">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="razon_social">@lang('proveedores.business_name') *</label>
                                    <input type="text" name="razon_social" id="razon_social"
                                        class="form-control @error('razon_social') is-invalid @enderror"
                                        value="{{ old('razon_social') }}">
                                    @error('razon_social')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="nombre_empresa">@lang('proveedores.commercial_name') @lang('common.optional')</label>
                                    <input type="text" name="nombre_comercial" id="nombre_empresa"
                                        class="form-control @error('nombre_comercial') is-invalid @enderror"
                                        value="{{ old('nombre_comercial') }}">
                                    @error('nombre_comercial')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                    <small class="form-text text-muted">@lang('caja.this_field_will_be_saved')
                                        proporciona</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">@lang('proveedores.email')</label>
                                    <input type="email" name="email" id="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        value="{{ old('email') }}">
                                    @error('email')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="telefono">@lang('proveedores.phone')</label>
                                    <input type="text" name="telefono" id="telefono"
                                        class="form-control @error('telefono') is-invalid @enderror"
                                        value="{{ old('telefono') }}">
                                    @error('telefono')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="direccion">@lang('proveedores.address')</label>
                            <textarea name="direccion" id="direccion" rows="2" class="form-control @error('direccion') is-invalid @enderror">{{ old('direccion') }}</textarea>
                            @error('direccion')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="contacto">@lang('proveedores.contact')</label>
                            <input type="text" name="contacto" id="contacto"
                                class="form-control @error('contacto') is-invalid @enderror"
                                value="{{ old('contacto') }}" placeholder="@lang('proveedores.contact_placeholder')">
                            @error('contacto')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="observaciones">@lang('proveedores.observations')</label>
                            <textarea name="observaciones" id="observaciones" rows="3"
                                class="form-control @error('observaciones') is-invalid @enderror">{{ old('observaciones') }}</textarea>
                            @error('observaciones')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" name="activo" class="custom-control-input" id="activo"
                                    {{ old('activo', true) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="activo">@lang('proveedores.active_proveedor')</label>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save mr-1"></i>
                            @lang('proveedores.save_proveedor')
                        </button>
                        <a href="{{ route('proveedores.index') }}" class="btn btn-default">
                            <i class="fas fa-arrow-left mr-1"></i>
                            @lang('caja.cancel')
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {

            function toggleFields() {
                const tipoDoc = $('#tipo_documento').val();
                if (tipoDoc === 'ruc') {
                    $('#persona_fields').hide();
                    $('#empresa_fields').show();
                    $('#razon_social').prop('required', true);
                    $('#nombre_persona').prop('required', false).val('');
                } else {
                    $('#persona_fields').show();
                    $('#empresa_fields').hide();
                    $('#razon_social').prop('required', false).val('');
                    $('#nombre_persona').prop('required', true);
                }
            }

            $('#tipo_documento').on('change', toggleFields);
            toggleFields();
        });
    </script>
@endpush
