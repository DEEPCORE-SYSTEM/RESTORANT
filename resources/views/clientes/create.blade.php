@extends('layouts.app')

@section('title')
    @lang('clientes.new_client')
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-user-plus mr-2"></i>
                        @lang('clientes.new_client')
                    </h3>
                </div>
                <form action="{{ route('clientes.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="tipo_documento">@lang('clientes.document_type') *</label>
                                    <select name="tipo_documento" id="tipo_documento" class="form-control" required>
                                        <option value="dni" {{ old('tipo_documento') == 'dni' ? 'selected' : '' }}>
                                            @lang('caja.dni')
                                        </option>
                                        <option value="ruc" {{ old('tipo_documento') == 'ruc' ? 'selected' : '' }}>
                                            @lang('caja.ruc_label')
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
                            <div class="col-md-7">
                                <div class="form-group">
                                    <label for="numero_documento">@lang('clientes.document_number') *</label>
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
                            <div class="col-md-1">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="button" id="btn_consultar" class="btn btn-info btn-block"
                                        title="@lang('clientes.query_sunat_reniec')">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="row" id="persona_fields">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="nombre_persona">@lang('clientes.full_name') *</label>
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
                                    <label for="razon_social">@lang('clientes.business_name') *</label>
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
                                    <label for="nombre_empresa">@lang('clientes.commercial_name') @lang('common.optional')</label>
                                    <input type="text" name="nombre_comercial" id="nombre_empresa"
                                        class="form-control @error('nombre_comercial') is-invalid @enderror"
                                        value="{{ old('nombre_comercial') }}">
                                    @error('nombre_comercial')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                    <small class="form-text text-muted">@lang('caja.this_field_will_be_saved')</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">@lang('clientes.email')</label>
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
                                    <label for="telefono">@lang('clientes.phone')</label>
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
                            <label for="direccion">@lang('clientes.address')</label>
                            <textarea name="direccion" id="direccion" rows="2"
                                class="form-control @error('direccion') is-invalid @enderror">{{ old('direccion') }}</textarea>
                            @error('direccion')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        {{-- Campos adicionales de SUNAT --}}
                        <div id="campos_sunat" style="display: none;">
                            <h5 class="mt-3 mb-3" style="border-bottom: 2px solid #007bff; padding-bottom: 5px;">
                                <i class="fas fa-building"></i> @lang('clientes.sunat_info')
                            </h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="estado">@lang('common.status')</label>
                                        <input type="text" name="estado" id="estado" class="form-control"
                                            value="{{ old('estado') }}" readonly style="background-color: #e9ecef;">
                                        <small class="form-text text-muted">@lang('clientes.taxpayer_status_sunat')</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="condicion">@lang('clientes.condition')</label>
                                        <input type="text" name="condicion" id="condicion" class="form-control"
                                            value="{{ old('condicion') }}" readonly style="background-color: #e9ecef;">
                                        <small class="form-text text-muted">@lang('clientes.taxpayer_condition_sunat')</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="ubigeo">@lang('clientes.ubigeo')</label>
                                        <input type="text" name="ubigeo" id="ubigeo" class="form-control"
                                            value="{{ old('ubigeo') }}" readonly style="background-color: #e9ecef;">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="distrito">@lang('clientes.district')</label>
                                        <input type="text" name="distrito" id="distrito" class="form-control"
                                            value="{{ old('distrito') }}" readonly style="background-color: #e9ecef;">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="provincia">@lang('clientes.province')</label>
                                        <input type="text" name="provincia" id="provincia" class="form-control"
                                            value="{{ old('provincia') }}" readonly style="background-color: #e9ecef;">
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label for="departamento">@lang('clientes.department')</label>
                                        <input type="text" name="departamento" id="departamento" class="form-control"
                                            value="{{ old('departamento') }}" readonly
                                            style="background-color: #e9ecef;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" name="activo" class="custom-control-input" id="activo"
                                    {{ old('activo', true) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="activo">@lang('clientes.active_client')</label>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save mr-1"></i>
                            @lang('clientes.save_client')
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
            let consultando = false;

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

            function consultarDocumento() {
                const tipoDoc = $('#tipo_documento').val();
                const numeroDoc = $('#numero_documento').val().trim();

                if (!numeroDoc) {
                    return;
                }

                // Validar longitud según tipo
                if (tipoDoc === 'ruc' && numeroDoc.length !== 11) {
                    return;
                }
                if (tipoDoc === 'dni' && numeroDoc.length !== 8) {
                    return;
                }

                if (consultando) return;
                consultando = true;

                const $btn = $('#btn_consultar');
                const $icon = $btn.find('i');
                $btn.prop('disabled', true);
                $icon.removeClass('fa-search').addClass('fa-spinner fa-spin');

                $.ajax({
                    url: '{{ route('clientes.consultar-documento') }}',
                    method: 'POST',
                    data: {
                        tipo_documento: tipoDoc,
                        numero_documento: numeroDoc,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success && response.data) {
                            const data = response.data;

                            if (tipoDoc === 'ruc') {
                                // Asegurar que los campos de empresa estén visibles
                                $('#persona_fields').hide();
                                $('#empresa_fields').show();
                                $('#razon_social').prop('required', true);
                                $('#nombre_persona').prop('required', false);

                                // RUC: Llenar datos de empresa
                                console.log('Datos recibidos para RUC:', data);

                                // Llenar razón social
                                if (data.razon_social) {
                                    $('#razon_social').val(data.razon_social);
                                    console.log('✓ Razón social:', data.razon_social);
                                }

                                // Llenar nombre comercial (si existe)
                                if (data.nombre_comercial) {
                                    $('#nombre_empresa').val(data.nombre_comercial);
                                    console.log('✓ Nombre comercial:', data.nombre_comercial);
                                } else {
                                    console.log('⚠ Nombre comercial no disponible en la respuesta');
                                }

                                // Llenar dirección
                                if (data.direccion) {
                                    $('#direccion').val(data.direccion);
                                    console.log('✓ Dirección:', data.direccion);
                                }

                                // Llenar campos de SUNAT y mostrarlos
                                let hayDatosSunat = false;

                                // Verificar que los elementos existan antes de llenarlos
                                console.log('Verificando elementos del DOM...');
                                console.log('Elemento estado existe:', $('#estado').length > 0);
                                console.log('Elemento condicion existe:', $('#condicion').length > 0);
                                console.log('Elemento distrito existe:', $('#distrito').length > 0);

                                if (data.estado) {
                                    const $estado = $('#estado');
                                    if ($estado.length > 0) {
                                        $estado.val(data.estado);
                                        hayDatosSunat = true;
                                        console.log('✓ Estado llenado:', data.estado);
                                    } else {
                                        console.error('✗ Elemento #estado no encontrado');
                                    }
                                }
                                if (data.condicion) {
                                    const $condicion = $('#condicion');
                                    if ($condicion.length > 0) {
                                        $condicion.val(data.condicion);
                                        hayDatosSunat = true;
                                        console.log('✓ Condición llenada:', data.condicion);
                                    } else {
                                        console.error('✗ Elemento #condicion no encontrado');
                                    }
                                }
                                if (data.ubigeo) {
                                    const $ubigeo = $('#ubigeo');
                                    if ($ubigeo.length > 0) {
                                        $ubigeo.val(data.ubigeo);
                                        hayDatosSunat = true;
                                        console.log('✓ Ubigeo llenado:', data.ubigeo);
                                    }
                                }
                                if (data.distrito) {
                                    const $distrito = $('#distrito');
                                    if ($distrito.length > 0) {
                                        $distrito.val(data.distrito);
                                        hayDatosSunat = true;
                                        console.log('✓ Distrito llenado:', data.distrito);
                                    } else {
                                        console.error('✗ Elemento #distrito no encontrado');
                                    }
                                }
                                if (data.provincia) {
                                    const $provincia = $('#provincia');
                                    if ($provincia.length > 0) {
                                        $provincia.val(data.provincia);
                                        hayDatosSunat = true;
                                        console.log('✓ Provincia llenada:', data.provincia);
                                    }
                                }
                                if (data.departamento) {
                                    const $departamento = $('#departamento');
                                    if ($departamento.length > 0) {
                                        $departamento.val(data.departamento);
                                        hayDatosSunat = true;
                                        console.log('✓ Departamento llenado:', data.departamento);
                                    }
                                }

                                // Mostrar campos de SUNAT si hay datos
                                if (hayDatosSunat) {
                                    const $camposSunat = $('#campos_sunat');
                                    if ($camposSunat.length > 0) {
                                        $camposSunat.slideDown(300);
                                        console.log('✓ Campos de SUNAT mostrados');
                                    } else {
                                        console.error('✗ Elemento #campos_sunat no encontrado');
                                    }
                                } else {
                                    console.warn('⚠ No hay datos de SUNAT para mostrar');
                                }

                                // Mostrar mensaje de éxito
                                mostrarMensaje(@json(__('clientes.data_queried_sunat')),
                                'success');
                            } else if (tipoDoc === 'dni') {
                                // DNI: Llenar datos de persona
                                if (data.nombre) {
                                    $('#nombre_persona').val(data.nombre.trim());
                                } else if (data.nombres && data.apellido_paterno) {
                                    const nombreCompleto = [
                                        data.nombres,
                                        data.apellido_paterno,
                                        data.apellido_materno || ''
                                    ].filter(Boolean).join(' ');
                                    $('#nombre_persona').val(nombreCompleto);
                                }

                                // Mostrar mensaje de éxito
                                mostrarMensaje(@json(__('clientes.data_queried_reniec')),
                                    'success');
                            }
                        } else {
                            mostrarMensaje(@json(__('clientes.no_data_found_for_document')),
                                'warning');
                        }
                    },
                    error: function(xhr) {
                        const mensaje = xhr.responseJSON?.message || @json(__('clientes.error_querying_document'));
                        mostrarMensaje(mensaje, 'danger');
                    },
                    complete: function() {
                        consultando = false;
                        $btn.prop('disabled', false);
                        $icon.removeClass('fa-spinner fa-spin').addClass('fa-search');
                    }
                });
            }

            function mostrarMensaje(mensaje, tipo) {
                // Remover mensajes anteriores
                $('.alert-consulta').remove();

                const alertClass = tipo === 'success' ? 'alert-success' :
                    tipo === 'warning' ? 'alert-warning' : 'alert-danger';

                const $alert = $('<div class="alert ' + alertClass +
                    ' alert-consulta alert-dismissible fade show" role="alert">' +
                    '<strong>' + mensaje + '</strong>' +
                    '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
                    '<span aria-hidden="true">&times;</span>' +
                    '</button>' +
                    '</div>');

                $('.card-body').prepend($alert);

                // Auto-ocultar después de 5 segundos
                setTimeout(function() {
                    $alert.fadeOut(function() {
                        $(this).remove();
                    });
                }, 5000);
            }

            // Consultar automáticamente cuando se completa el número de documento
            let timeoutConsulta;
            $('#numero_documento').on('input', function() {
                clearTimeout(timeoutConsulta);
                const numeroDoc = $(this).val().trim();
                const tipoDoc = $('#tipo_documento').val();

                // Esperar 1 segundo después de que el usuario deje de escribir
                timeoutConsulta = setTimeout(function() {
                    if (tipoDoc === 'ruc' && numeroDoc.length === 11) {
                        consultarDocumento();
                    } else if (tipoDoc === 'dni' && numeroDoc.length === 8) {
                        consultarDocumento();
                    }
                }, 1000);
            });

            // Consultar al hacer clic en el botón
            $('#btn_consultar').on('click', consultarDocumento);

            $('#tipo_documento').on('change', toggleFields);
            toggleFields();
        });
    </script>
@endpush
