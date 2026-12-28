{{-- TAB IMPUESTOS --}}
<div class="tab-pane fade" id="panel-impuestos" role="tabpanel">
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="porcentaje_impuesto">@lang('configuracion.porcentaje_impuesto') *</label>
                <input type="number" step="0.01" min="0" max="100"
                    class="form-control" id="porcentaje_impuesto"
                    name="configuraciones[porcentaje_impuesto]"
                    value="{{ \App\Models\Configuracion::obtener('porcentaje_impuesto', 19) }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="nombre_impuesto">@lang('configuracion.nombre_impuesto')</label>
                <input type="text" class="form-control" id="nombre_impuesto"
                    name="configuraciones[nombre_impuesto]"
                    value="{{ \App\Models\Configuracion::obtener('nombre_impuesto', 'IGV') }}">
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[incluir_impuesto_precio]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="incluir_impuesto_precio"
                        name="configuraciones[incluir_impuesto_precio]" value="true"
                        {{ \App\Models\Configuracion::obtener('incluir_impuesto_precio', false) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="incluir_impuesto_precio">@lang('configuracion.incluir_impuesto_precio')</label>
                </div>
            </div>
        </div>
    </div>
</div>

