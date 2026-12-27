# Flujo de Negocio: Salón, Pedidos y KDS (Cocina / Barra)

Este documento define la máquina de estados, el enrutamiento de producción y las validaciones del ciclo de pedido en salón.

---

## 1. Máquina de Estados de Pedidos y Mesas

### Estados del Pedido (`Pedido::ESTADOS_ACTIVOS` en [Pedido.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Models/Pedido.php))
1. `borrador`: Creado en la mesa por el mesero; aún no se ha despachado a producción. Puede editarse libremente.
2. `en_preparacion`: Enviado a cocina/barra mediante `enviarACocina()`.
3. `lista`: Todas las comandas asociadas fueron marcadas como listas en cocina y barra.
4. `pendiente_pago`: El mesero o cliente solicitó la cuenta (`solicitarCuenta()`). La mesa pasa a estado de espera de cobro en caja.
5. `parcialmente_pagado`: En caso de división de cuenta, se han realizado pagos parciales pero resta saldo pendiente.
6. `pagado`: Liquidado al 100%. Desencadena `PagoCompletado`, liberación de mesa y descuento de inventario.
7. `anulado` / `cancelado`: Solo permitido bajo permiso `can:anular pedidos`, dejando registro en auditoría.

---

## 2. Enrutamiento de Producción por Área

El restaurante divide la producción entre cocina de calientes/fríos y barra de bebidas:

- Cada producto tiene un campo `area_produccion`:
  - `'cocina'` (pizzas, pastas, entradas, postres de cocina).
  - `'barra'` (cafés, cócteles, jugos, cervezas, bebidas embotelladas).
- Al ejecutarse `enviarACocina()` en [PedidosController.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Http/Controllers/PedidosController.php), se invoca a [GenerarComandasPorAreaService.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Services/GenerarComandasPorAreaService.php):
  1. Agrupa los ítems del pedido según su área de producción.
  2. Crea registros independientes en la tabla `comandas` con su tipo (`cocina` o `barra`).
  3. Crea los registros `detalle_comanda` con cantidades y notas especiales.
  4. La pantalla de cocina ([CocinaController.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Http/Controllers/CocinaController.php)) solo consulta comandas de tipo `cocina`.
  5. La pantalla de barra ([BarraController.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Http/Controllers/BarraController.php)) solo consulta comandas de tipo `barra`.

---

## 3. Estados de Comanda en Pantalla KDS

Cada comanda e ítem transita por:
1. `pendiente` (badge rojo/ámbar): recién llegada a la pantalla.
2. `preparando` (badge azul/ámbar): el cocinero o bartender tocó el ítem para indicar inicio de elaboración (dispara `DetalleComandaMarcadoPreparando`).
3. `listo` (badge verde): plato terminado (dispara `DetalleComandaMarcadoListo`). Cuando todos los ítems de un pedido están listos, se dispara `ComandaCompletada` y el pedido cambia su estado a `lista`.
