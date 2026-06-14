{{-- TAB SISTEMA --}}
<div class="tab-pane fade" id="panel-sistema" role="tabpanel">
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="formato_fecha">Formato de fecha</label>
                <select class="form-control" id="formato_fecha"
                    name="configuraciones[formato_fecha]">
                    <option value="d/m/Y"
                        {{ \App\Models\Configuracion::obtener('formato_fecha', 'd/m/Y') === 'd/m/Y' ? 'selected' : '' }}>
                        DD/MM/YYYY</option>
                    <option value="Y-m-d"
                        {{ \App\Models\Configuracion::obtener('formato_fecha', 'd/m/Y') === 'Y-m-d' ? 'selected' : '' }}>
                        YYYY-MM-DD</option>
                    <option value="m/d/Y"
                        {{ \App\Models\Configuracion::obtener('formato_fecha', 'd/m/Y') === 'm/d/Y' ? 'selected' : '' }}>
                        MM/DD/YYYY</option>
                </select>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="formato_hora">Formato de hora</label>
                <select class="form-control" id="formato_hora"
                    name="configuraciones[formato_hora]">
                    <option value="H:i"
                        {{ \App\Models\Configuracion::obtener('formato_hora', 'H:i') === 'H:i' ? 'selected' : '' }}>
                        24 horas (14:30)</option>
                    <option value="h:i A"
                        {{ \App\Models\Configuracion::obtener('formato_hora', 'H:i') === 'h:i A' ? 'selected' : '' }}>
                        12 horas (02:30 PM)</option>
                </select>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="tiempo_inactividad_cancelacion">Minutos de inactividad para
                    cancelar pedido sin consumo</label>
                <input type="number" min="0" class="form-control"
                    id="tiempo_inactividad_cancelacion"
                    name="configuraciones[tiempo_inactividad_cancelacion]"
                    value="{{ \App\Models\Configuracion::obtener('tiempo_inactividad_cancelacion', 10) }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="timeout_sesion">Timeout de sesión (minutos)</label>
                <input type="number" min="0" class="form-control"
                    id="timeout_sesion" name="configuraciones[timeout_sesion]"
                    value="{{ \App\Models\Configuracion::obtener('timeout_sesion', 120) }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="tiempo_refresh_cocina">Tiempo de actualización automática en cocina
                    (segundos)</label>
                <input type="number" min="1" class="form-control"
                    id="tiempo_refresh_cocina" name="configuraciones[tiempo_refresh_cocina]"
                    value="{{ \App\Models\Configuracion::obtener('tiempo_refresh_cocina', 5) }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="tiempo_refresh_barra">Tiempo de actualización automática en barra
                    (segundos)</label>
                <input type="number" min="1" class="form-control"
                    id="tiempo_refresh_barra" name="configuraciones[tiempo_refresh_barra]"
                    value="{{ \App\Models\Configuracion::obtener('tiempo_refresh_barra', 5) }}">
            </div>
        </div>
    </div>
</div>

