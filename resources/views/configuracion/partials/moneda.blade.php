{{-- TAB MONEDA --}}
<div class="tab-pane fade" id="panel-moneda" role="tabpanel">
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="simbolo_moneda">Símbolo de moneda</label>
                <input type="text" class="form-control" id="simbolo_moneda"
                    name="configuraciones[simbolo_moneda]"
                    value="{{ \App\Models\Configuracion::obtener('simbolo_moneda', 'S/') }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="nombre_moneda">Nombre de la moneda</label>
                <input type="text" class="form-control" id="nombre_moneda"
                    name="configuraciones[nombre_moneda]"
                    value="{{ \App\Models\Configuracion::obtener('nombre_moneda', 'Soles') }}">
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <label for="formato_moneda">Formato de moneda</label>
                <select class="form-control" id="formato_moneda"
                    name="configuraciones[formato_moneda]">
                    <option value="prefix"
                        {{ \App\Models\Configuracion::obtener('formato_moneda', 'prefix') === 'prefix' ? 'selected' : '' }}>
                        Prefijo (S/ 100.00)</option>
                    <option value="suffix"
                        {{ \App\Models\Configuracion::obtener('formato_moneda', 'prefix') === 'suffix' ? 'selected' : '' }}>
                        Sufijo (100.00 S/)</option>
                </select>
            </div>
        </div>
    </div>
</div>

