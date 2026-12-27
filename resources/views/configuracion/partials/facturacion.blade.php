{{-- TAB FACTURACIÓN ELECTRÓNICA --}}
<div class="tab-pane fade" id="panel-facturacion" role="tabpanel">
    <div class="row">
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[greenter_habilitado]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="greenter_habilitado" name="configuraciones[greenter_habilitado]"
                        value="true"
                        {{ \App\Models\Configuracion::obtener('greenter_habilitado', false) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="greenter_habilitado">Habilitar
                        facturación electrónica con Greenter</label>
                </div>
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[greenter_modo_pruebas]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="greenter_modo_pruebas"
                        name="configuraciones[greenter_modo_pruebas]" value="true"
                        {{ \App\Models\Configuracion::obtener('greenter_modo_pruebas', true) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="greenter_modo_pruebas">Modo de
                        pruebas de Greenter (BETA)</label>
                </div>
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <label for="greenter_ruta_certificado">Certificado Digital</label>
                @php
                    $certificadoActual = \App\Models\Configuracion::obtener(
                        'greenter_ruta_certificado',
                        '',
                    );
                    $certificadoExiste =
                        $certificadoActual && file_exists($certificadoActual);
                @endphp
                @if ($certificadoExiste)
                    <div class="alert alert-info mb-2">
                        <i class="fas fa-check-circle mr-1"></i>
                        Certificado configurado: <code>{{ $certificadoActual }}</code>
                    </div>
                @endif
                <div class="custom-file mb-2">
                    <input type="file" class="custom-file-input" id="certificado_archivo"
                        name="certificado_archivo" accept=".pem,.p12,.pfx"
                        onchange="updateCertificadoLabel(this)">
                    <label class="custom-file-label" for="certificado_archivo">
                        {{ $certificadoExiste ? 'Cambiar certificado' : 'Subir certificado (.pem, .p12, .pfx)' }}
                    </label>
                </div>
                <small class="form-text text-muted d-block mb-2">O ingresa la ruta absoluta del
                    certificado</small>
                <input type="text" class="form-control" id="greenter_ruta_certificado"
                    name="configuraciones[greenter_ruta_certificado]"
                    value="{{ $certificadoActual }}" placeholder="/ruta/al/certificado.pem">
                <small class="form-text text-muted">
                    <i class="fas fa-info-circle"></i> Formatos soportados: .pem, .p12, .pfx
                </small>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="greenter_certificado_password">Contraseña del certificado PKCS#12
                    (si aplica)</label>
                <input type="password" class="form-control"
                    id="greenter_certificado_password"
                    name="configuraciones[greenter_certificado_password]"
                    value=""
                    autocomplete="new-password"
                    placeholder="{{ \App\Models\Configuracion::tieneValor('greenter_certificado_password') ? '•••••••• (configurada — dejar vacío para mantener)' : '' }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="greenter_ruc">RUC de la empresa</label>
                <input type="text" class="form-control" id="greenter_ruc"
                    name="configuraciones[greenter_ruc]"
                    value="{{ \App\Models\Configuracion::obtener('greenter_ruc', '') }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="greenter_usuario_sol">Usuario Clave SOL</label>
                <input type="text" class="form-control" id="greenter_usuario_sol"
                    name="configuraciones[greenter_usuario_sol]"
                    value="{{ \App\Models\Configuracion::obtener('greenter_usuario_sol', '') }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="greenter_clave_sol">Contraseña Clave SOL</label>
                <input type="password" class="form-control" id="greenter_clave_sol"
                    name="configuraciones[greenter_clave_sol]"
                    value=""
                    autocomplete="new-password"
                    placeholder="{{ \App\Models\Configuracion::tieneValor('greenter_clave_sol') ? '•••••••• (configurada — dejar vacío para mantener)' : '' }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="greenter_nombre_comercial">Nombre comercial de la empresa</label>
                <input type="text" class="form-control" id="greenter_nombre_comercial"
                    name="configuraciones[greenter_nombre_comercial]"
                    value="{{ \App\Models\Configuracion::obtener('greenter_nombre_comercial', '') }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="greenter_codigo_local">Código de establecimiento asignado por
                    SUNAT</label>
                <input type="text" class="form-control" id="greenter_codigo_local"
                    name="configuraciones[greenter_codigo_local]"
                    value="{{ \App\Models\Configuracion::obtener('greenter_codigo_local', '0000') }}">
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="form-group">
                <label for="greenter_ubigeo">Código de ubigeo</label>
                <input type="text" class="form-control" id="greenter_ubigeo"
                    name="configuraciones[greenter_ubigeo]"
                    value="{{ \App\Models\Configuracion::obtener('greenter_ubigeo', '150101') }}">
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="form-group">
                <label for="greenter_departamento">Departamento</label>
                <input type="text" class="form-control" id="greenter_departamento"
                    name="configuraciones[greenter_departamento]"
                    value="{{ \App\Models\Configuracion::obtener('greenter_departamento', 'LIMA') }}">
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="form-group">
                <label for="greenter_provincia">Provincia</label>
                <input type="text" class="form-control" id="greenter_provincia"
                    name="configuraciones[greenter_provincia]"
                    value="{{ \App\Models\Configuracion::obtener('greenter_provincia', 'LIMA') }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="greenter_distrito">Distrito</label>
                <input type="text" class="form-control" id="greenter_distrito"
                    name="configuraciones[greenter_distrito]"
                    value="{{ \App\Models\Configuracion::obtener('greenter_distrito', 'LIMA') }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="greenter_urbanizacion">Urbanización</label>
                <input type="text" class="form-control" id="greenter_urbanizacion"
                    name="configuraciones[greenter_urbanizacion]"
                    value="{{ \App\Models\Configuracion::obtener('greenter_urbanizacion', '-') }}">
            </div>
        </div>
    </div>
</div>

