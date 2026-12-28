{{-- TAB IMPRESIÓN --}}
<div class="tab-pane fade" id="panel-impresion" role="tabpanel">
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="impresora_ticket">@lang('configuracion.impresora_ticket')</label>
                <input type="text" class="form-control" id="impresora_ticket"
                    name="configuraciones[impresora_ticket]"
                    value="{{ \App\Models\Configuracion::obtener('impresora_ticket', '') }}">
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="form-group">
                <label for="tamaño_ticket">@lang('configuracion.tamaño_ticket')</label>
                <select class="form-control" id="tamaño_ticket"
                    name="configuraciones[tamaño_ticket]">
                    <option value="80mm"
                        {{ \App\Models\Configuracion::obtener('tamaño_ticket', '80mm') === '80mm' ? 'selected' : '' }}>
                        @lang('configuracion.ticket_80mm')</option>
                    <option value="58mm"
                        {{ \App\Models\Configuracion::obtener('tamaño_ticket', '80mm') === '58mm' ? 'selected' : '' }}>
                        @lang('configuracion.ticket_58mm')</option>
                    <option value="A4"
                        {{ \App\Models\Configuracion::obtener('tamaño_ticket', '80mm') === 'A4' ? 'selected' : '' }}>
                        @lang('configuracion.ticket_a4')</option>
                </select>
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[mostrar_logo_ticket]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="mostrar_logo_ticket" name="configuraciones[mostrar_logo_ticket]"
                        value="true"
                        {{ \App\Models\Configuracion::obtener('mostrar_logo_ticket', true) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="mostrar_logo_ticket">@lang('configuracion.mostrar_logo_ticket')</label>
                </div>
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[mostrar_codigo_qr]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="mostrar_codigo_qr" name="configuraciones[mostrar_codigo_qr]"
                        value="true"
                        {{ \App\Models\Configuracion::obtener('mostrar_codigo_qr', false) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="mostrar_codigo_qr">@lang('configuracion.mostrar_codigo_qr')</label>
                </div>
            </div>
        </div>
    </div>
</div>

