# Flujo de Negocio: Inventario, Compras y Auditoría

Este documento define la gestión de stock, sincronización automática tras ventas y la trazabilidad de seguridad mediante auditoría y permisos Spatie.

---

## 1. Descuento Automático de Inventario (Kardex)

La sincronización de stock no se realiza en el controlador para evitar acoplamiento y bloqueos de interfaz; se procesa de forma asíncrona o desacoplada a través del evento `PagoCompletado` en [DescontarInventarioListener.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Listeners/DescontarInventarioListener.php):

1. **Filtro de Control de Stock:**
   - Solo se descuentan productos que tengan activa la bandera `producto.requiereControlDeStockEnVenta()`.
2. **Bloqueo Pesimista contra Concurrencia:**
   ```php
   DB::transaction(function () use ($producto, $detalle, $pedido) {
       $inventario = Inventario::where('producto_id', $producto->id)
           ->lockForUpdate()
           ->first();
       // ...
       $inventario->stock_actual -= $detalle->cantidad;
       $inventario->save();

       MovimientoInventario::create([
           'inventario_id' => $inventario->id,
           'tipo' => 'salida',
           'cantidad' => $detalle->cantidad,
           'motivo' => 'Venta - Pedido #' . $pedido->id,
           'user_id' => Auth::id() ?? $pedido->user_id,
       ]);
   });
   ```
3. **Alertas de Stock Insuficiente:**
   - Si `stock_actual < cantidad`, se registra una advertencia en el log y se genera una alerta visible en el módulo de inventario.

---

## 2. Compras y Abastecimiento

Implementado en [CompraService.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Services/CompraService.php):

- Registro de compra a proveedores formales con RUC.
- Desglose de detalle de compra con precio unitario, cantidad e IGV.
- Al completarse la recepción de compra:
  - Se incrementa el `stock_actual` en `inventario`.
  - Se crea un registro de `tipo: 'entrada'` en `movimientos_inventario`.
  - Se actualiza el costo promedio o último costo de compra del insumo.

---

## 3. Matriz de Permisos Spatie y Auditoría

La tabla `auditoria` registra toda acción crítica con:
- `user_id`: Operador que ejecutó la acción.
- `accion`: `anulacion_pedido`, `descuento_aplicado`, `apertura_caja`, `cierre_caja`, `ajuste_stock`, etc.
- `detalles`: Datos anteriores y posteriores en formato JSON.
- `ip`: Dirección IP del terminal.

### Permisos Clave del Sistema:
- `ver caja`, `abrir caja`, `cerrar caja`, `ver historial caja`.
- `procesar pagos`, `dividir cuenta`, `aplicar descuentos`.
- `anular pedidos`, `corregir pedidos pagados`.
- `ver cocina`, `marcar preparando`, `marcar listo`.
- `ver barra`, `marcar preparando barra`, `marcar listo barra`.
- `ver inventario`, `editar inventario`.
