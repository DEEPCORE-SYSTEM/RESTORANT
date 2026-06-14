{{-- TAB DESCUENTOS --}}
<div class="tab-pane fade" id="panel-descuentos" role="tabpanel">
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="descuento_maximo">Descuento máximo permitido (%)</label>
                <input type="number" step="0.01" min="0" max="100"
                    class="form-control" id="descuento_maximo"
                    name="configuraciones[descuento_maximo]"
                    value="{{ \App\Models\Configuracion::obtener('descuento_maximo', 50) }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="limite_autorizacion_descuento">Límite de descuento sin autorización
                    (%)</label>
                <input type="number" step="0.01" min="0" max="100"
                    class="form-control" id="limite_autorizacion_descuento"
                    name="configuraciones[limite_autorizacion_descuento]"
                    value="{{ \App\Models\Configuracion::obtener('limite_autorizacion_descuento', 20) }}">
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[requiere_autorizacion_descuento]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="requiere_autorizacion_descuento"
                        name="configuraciones[requiere_autorizacion_descuento]" value="true"
                        {{ \App\Models\Configuracion::obtener('requiere_autorizacion_descuento', true) ? 'checked' : '' }}>
                    <label class="custom-control-label"
                        for="requiere_autorizacion_descuento">Requiere autorización para
                        descuentos</label>
                </div>
            </div>
        </div>
    </div>
</div>

