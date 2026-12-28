{{-- TAB INVENTARIO --}}
<div class="tab-pane fade" id="panel-inventario" role="tabpanel">
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="alerta_stock_bajo">@lang('configuracion.alerta_stock_bajo')</label>
                <input type="number" min="0" class="form-control"
                    id="alerta_stock_bajo" name="configuraciones[alerta_stock_bajo]"
                    value="{{ \App\Models\Configuracion::obtener('alerta_stock_bajo', 10) }}">
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[control_stock_obligatorio]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="control_stock_obligatorio"
                        name="configuraciones[control_stock_obligatorio]" value="true"
                        {{ \App\Models\Configuracion::obtener('control_stock_obligatorio', true) ? 'checked' : '' }}>
                    <label class="custom-control-label"
                        for="control_stock_obligatorio">@lang('configuracion.control_stock_obligatorio')</label>
                </div>
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[permitir_venta_sin_stock]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="permitir_venta_sin_stock"
                        name="configuraciones[permitir_venta_sin_stock]" value="true"
                        {{ \App\Models\Configuracion::obtener('permitir_venta_sin_stock', false) ? 'checked' : '' }}>
                    <label class="custom-control-label"
                        for="permitir_venta_sin_stock">@lang('configuracion.permitir_venta_sin_stock')</label>
                </div>
            </div>
        </div>
    </div>
</div>

