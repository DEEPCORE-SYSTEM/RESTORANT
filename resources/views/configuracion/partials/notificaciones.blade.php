{{-- TAB NOTIFICACIONES --}}
<div class="tab-pane fade" id="panel-notificaciones" role="tabpanel">
    <div class="row">
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[notificar_nuevo_pedido]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="notificar_nuevo_pedido"
                        name="configuraciones[notificar_nuevo_pedido]" value="true"
                        {{ \App\Models\Configuracion::obtener('notificar_nuevo_pedido', true) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="notificar_nuevo_pedido">Notificar
                        nuevos pedidos</label>
                </div>
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[notificar_pedido_listo]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="notificar_pedido_listo"
                        name="configuraciones[notificar_pedido_listo]" value="true"
                        {{ \App\Models\Configuracion::obtener('notificar_pedido_listo', true) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="notificar_pedido_listo">Notificar
                        cuando pedido está listo</label>
                </div>
            </div>
        </div>
        <div class="col-md-12 mb-3">
            <div class="form-group">
                <input type="hidden" name="configuraciones[sonido_notificacion]"
                    value="false">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input"
                        id="sonido_notificacion" name="configuraciones[sonido_notificacion]"
                        value="true"
                        {{ \App\Models\Configuracion::obtener('sonido_notificacion', true) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="sonido_notificacion">Reproducir
                        sonido en notificaciones</label>
                </div>
            </div>
        </div>
    </div>
</div>

