{{-- TAB OPERACIÓN --}}
<div class="tab-pane fade" id="panel-operacion" role="tabpanel">
    <div class="row">
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[cocina_habilitada]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="cocina_habilitada" name="configuraciones[cocina_habilitada]"
                        value="true"
                        {{ \App\Models\Configuracion::obtener('cocina_habilitada', true) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="cocina_habilitada">Habilitar
                        módulo de cocina</label>
                </div>
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[barra_habilitada]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="barra_habilitada"
                        name="configuraciones[barra_habilitada]" value="true"
                        {{ \App\Models\Configuracion::obtener('barra_habilitada', true) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="barra_habilitada">Habilitar
                        módulo de barra</label>
                </div>
            </div>
        </div>
    </div>
</div>

