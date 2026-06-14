@extends('layouts.app')

@section('title')
    @lang('clientes.edit_client')
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card card-warning">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-user-edit mr-2"></i>
                        @lang('clientes.edit_client')
                    </h3>
                </div>
                <form action="{{ route('clientes.update', $cliente) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="tipo_documento">@lang('clientes.document_type') *</label>
                                    <select name="tipo_documento" id="tipo_documento" class="form-control" required>
                                        <option value="dni" {{ $cliente->tipo_documento == 'dni' ? 'selected' : '' }}>
                                            @lang('caja.dni')
                                        </option>
                                        <option value="ruc" {{ $cliente->tipo_documento == 'ruc' ? 'selected' : '' }}>
                                            @lang('caja.ruc_label')
                                        </option>
                                        <option value="ce" {{ $cliente->tipo_documento == 'ce' ? 'selected' : '' }}>
                                            @lang('caja.foreign_id')</option>
                                        <option value="passport"
                                            {{ $cliente->tipo_documento == 'passport' ? 'selected' : '' }}>
                                            @lang('caja.passport')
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
                                    <label for="numero_documento">@lang('clientes.document_number') *</label>
                                    <input type="text" name="numero_documento" id="numero_documento"
                                        class="form-control @error('numero_documento') is-invalid @enderror"
                                        value="{{ old('numero_documento', $cliente->numero_documento) }}" required>
                                    @error('numero_documento')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row" id="persona_fields"
                            style="display: {{ $cliente->tipo_documento != 'ruc' ? 'block' : 'none' }};">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="nombre_persona">@lang('clientes.full_name') *</label>
                                    <input type="text" name="nombre" id="nombre_persona"
                                        class="form-control @error('nombre') is-invalid @enderror"
                                        value="{{ old('nombre', $cliente->nombre) }}">
                                    @error('nombre')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row" id="empresa_fields"
                            style="display: {{ $cliente->tipo_documento == 'ruc' ? 'block' : 'none' }};">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="razon_social">@lang('clientes.business_name') *</label>
                                    <input type="text" name="razon_social" id="razon_social"
                                        class="form-control @error('razon_social') is-invalid @enderror"
                                        value="{{ old('razon_social', $cliente->razon_social) }}">
                                    @error('razon_social')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="nombre_empresa">@lang('clientes.commercial_name') @lang('common.optional')</label>
                                    <input type="text" name="nombre" id="nombre_empresa"
                                        class="form-control @error('nombre') is-invalid @enderror"
                                        value="{{ old('nombre', $cliente->nombre) }}">
                                    @error('nombre')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">@lang('clientes.email')</label>
                                    <input type="email" name="email" id="email"
                                        class="form-control @error('email') is-invalid @enderror"
                                        value="{{ old('email', $cliente->email) }}">
                                    @error('email')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="telefono">@lang('clientes.phone')</label>
                                    <input type="text" name="telefono" id="telefono"
                                        class="form-control @error('telefono') is-invalid @enderror"
                                        value="{{ old('telefono', $cliente->telefono) }}">
                                    @error('telefono')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="direccion">@lang('clientes.address')</label>
                            <textarea name="direccion" id="direccion" rows="2" class="form-control @error('direccion') is-invalid @enderror">{{ old('direccion', $cliente->direccion) }}</textarea>
                            @error('direccion')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" name="activo" class="custom-control-input" id="activo"
                                    {{ old('activo', $cliente->activo) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="activo">@lang('clientes.active_client')</label>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-save mr-1"></i>
                            @lang('clientes.update_client')
                        </button>
                        <a href="{{ route('clientes.index') }}" class="btn btn-default">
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
                    $('#nombre_persona').prop('required', false);
                } else {
                    $('#persona_fields').show();
                    $('#empresa_fields').hide();
                    $('#razon_social').prop('required', false);
                    $('#nombre_persona').prop('required', true);
                }
            }

            $('#tipo_documento').on('change', toggleFields);
            toggleFields();
        });
    </script>
@endpush
