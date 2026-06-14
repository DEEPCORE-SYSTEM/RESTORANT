{{-- Modal para Agregar Cliente --}}
<div class="modal fade" id="modalAgregarCliente" tabindex="-1" role="dialog" aria-labelledby="modalAgregarClienteLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title text-white" id="modalAgregarClienteLabel">
                    <i class="fas fa-user-plus mr-2"></i>
                    @lang('clientes.new_client')
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formAgregarCliente" method="POST" action="{{ route('clientes.store') }}">
                @csrf
                <div class="modal-body">
                    <div id="alertClienteModal" class="alert" style="display: none;"></div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="modal_tipo_documento">@lang('clientes.document_type') *</label>
                                <select name="tipo_documento" id="modal_tipo_documento" class="form-control" required>
                                    <option value="">-- Seleccione --</option>
                                    <option value="dni" selected>@lang('caja.dni')</option>
                                    <option value="ruc">@lang('caja.ruc_label')</option>
                                    <option value="ce">@lang('caja.foreign_id')</option>
                                    <option value="passport">@lang('caja.passport')</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="form-group">
                                <label for="modal_numero_documento">@lang('clientes.document_number') *</label>
                                <input type="text" name="numero_documento" id="modal_numero_documento"
                                    class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-1">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="button" id="btn_consultar_modal" class="btn btn-info btn-block"
                                    title="Consultar en SUNAT/RENIEC">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="row" id="modal_persona_fields">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="modal_nombre_persona">@lang('clientes.full_name') *</label>
                                <input type="text" name="nombre" id="modal_nombre_persona" class="form-control"
                                    required>
                            </div>
                        </div>
                    </div>

                    <div class="row" id="modal_empresa_fields" style="display: none;">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="modal_razon_social">@lang('clientes.business_name') *</label>
                                <input type="text" name="razon_social" id="modal_razon_social" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="modal_nombre_comercial">@lang('clientes.commercial_name')
                                    @lang('common.optional')</label>
                                <input type="text" name="nombre_comercial" id="modal_nombre_comercial"
                                    class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="modal_email">@lang('clientes.email')</label>
                                <input type="email" name="email" id="modal_email" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="modal_telefono">@lang('clientes.phone')</label>
                                <input type="text" name="telefono" id="modal_telefono" class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="modal_direccion">@lang('clientes.address')</label>
                        <textarea name="direccion" id="modal_direccion" rows="2" class="form-control"></textarea>
                    </div>

                    {{-- Campos adicionales de SUNAT --}}
                    <div class="row" id="modal_campos_sunat" style="display: none;">
                        <div class="col-md-12">
                            <h5 class="mt-3 mb-3" style="border-bottom: 2px solid #007bff; padding-bottom: 5px;">
                                <i class="fas fa-building"></i> Información de SUNAT
                            </h5>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="modal_estado">Estado</label>
                                <input type="text" name="estado" id="modal_estado" class="form-control" readonly
                                    style="background-color: #e9ecef;">
                                <small class="form-text text-muted">Estado del contribuyente según SUNAT</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="modal_condicion">Condición</label>
                                <input type="text" name="condicion" id="modal_condicion" class="form-control"
                                    readonly style="background-color: #e9ecef;">
                                <small class="form-text text-muted">Condición del contribuyente (HABIDO/NO
                                    HABIDO)</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="modal_ubigeo">Ubigeo</label>
                                <input type="text" name="ubigeo" id="modal_ubigeo" class="form-control" readonly
                                    style="background-color: #e9ecef;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="modal_distrito">Distrito</label>
                                <input type="text" name="distrito" id="modal_distrito" class="form-control"
                                    readonly style="background-color: #e9ecef;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="modal_provincia">Provincia</label>
                                <input type="text" name="provincia" id="modal_provincia" class="form-control"
                                    readonly style="background-color: #e9ecef;">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="modal_departamento">Departamento</label>
                                <input type="text" name="departamento" id="modal_departamento"
                                    class="form-control" readonly style="background-color: #e9ecef;">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" name="activo" class="custom-control-input" id="modal_activo"
                                checked>
                            <label class="custom-control-label" for="modal_activo">@lang('clientes.active_client')</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i>
                        @lang('caja.cancel')
                    </button>
                    <button type="submit" class="btn btn-primary" id="btnGuardarCliente">
                        <i class="fas fa-save mr-1"></i>
                        @lang('clientes.save_client')
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
