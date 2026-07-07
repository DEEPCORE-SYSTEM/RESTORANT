# Diseño: Responsividad móvil del flujo mesero + caja

**Fecha:** 2026-07-06
**Estado:** Aprobado por el usuario
**Referencia visual:** app de mesero de Menulux (capturas analizadas), patrones de Loyverse/Square/Toast.

## Contexto

El sistema POS (Laravel 12 + AdminLTE 3.2 + Bootstrap 4.6, CSS propio en
`resources/css/app.css` y `resources/css/pago.css`) se diseñó para escritorio
y tablet. El personal ahora usa principalmente teléfonos (360–430px, vertical).
El escritorio debe quedar exactamente igual: todos los cambios móviles viven
detrás de media queries `max-width: 767px` / `575px`.

## Alcance (aprobado)

Prioridad del usuario: flujo mesero (mesas + pedidos POS) y caja (pago).
Pantallas secundarias de caja: solo CSS. El resto del sistema queda fuera
de este trabajo.

Orden de implementación acordado:

1. **Mesas** (`resources/views/mesas/index.blade.php`)
2. **POS de pedidos** (`resources/views/pedidos/pos.blade.php` + partials)
3. **Pago** (`resources/views/caja/pago.blade.php` + partials)
4. **Caja secundarias** (index, historial, abrir turno) — solo CSS

## Reglas duras

- Escritorio intacto: cambios solo bajo media queries móviles.
- No tocar IDs/clases que consume JavaScript (en especial
  `scripts-pago.blade.php`: `.monto-cuenta-*`, `#cliente_id`, `.metodo-pago-cuenta`, etc.).
  Verificar cada clase contra el JS antes de mover markup.
- Targets táctiles ≥44px (principio existente en PRODUCT.md).
- El CSS nuevo va en `app.css` / `pago.css`; el CSS inline de las vistas se
  migra allí cuando se toque esa vista.

## Diseño por pantalla (basado en Menulux)

### 1. Mesas

- Las 5 tarjetas de métricas (`.mesas-dashboard`) **se ocultan** en móvil;
  la pantalla arranca directo en el grid. En escritorio se mantienen.
- Grid de mesas: tiles compactos en **2–3 columnas** según ancho
  (`repeat(auto-fill, minmax(~110–140px, 1fr))`).
- Tile de mesa ocupada muestra: número, **monto acumulado**, mesero y hora
  (como Menulux). Libre: número + estado. El color de fondo/borde comunica
  el estado (verde libre / rojo ladrillo ocupada / ámbar reservada).
- Filtros/acciones como fila de chips con scroll horizontal.
- El bloque `<style>` inline de la vista se migra a `app.css`.

### 2. POS de pedidos

- Header colapsa a una fila: volver + "Mesa N" + total + estado
  (mesero y fecha pasan a texto secundario u ocultos).
- Categorías: tabs/chips de texto en una línea con scroll horizontal.
- Productos: grid de **2–3 columnas** foto + nombre + precio;
  descripción y etiqueta de categoría ocultas en móvil.
- Carrito: en móvil el catálogo ocupa toda la pantalla; una **barra fija
  inferior** muestra total + nº ítems y abre el carrito como **panel a
  pantalla completa** con steppers ± grandes por ítem, total grande y
  "Enviar a cocina" (verde) fijo abajo. "Cobrar" visible cuando aplica.

### 3. Pago

- Total del pedido en tipografía grande arriba.
- Resumen del pedido colapsable (visible el total, expandible el detalle).
- Formulario a una columna; métodos de pago como botones grandes.
- Tablas del resumen → filas apiladas tipo tarjeta solo con CSS.
- Modales (dividir cuenta, agregar cliente, cerrar caja) a pantalla
  completa en móvil.
- Mejora opcional (fase posterior): atajos de billetes (exacto/20/50/100).

### 4. Caja secundarias (solo CSS)

- Tablas dentro de contenedores con scroll horizontal propio.
- Stat-cards apiladas, botones a ancho completo.

## Verificación

- `php artisan view:cache` tras cada fase (compilación blade).
- Revisión visual con el usuario en su teléfono al cerrar cada fase.

## Decisiones registradas

- Se descartó: vistas móviles dedicadas (duplican mantenimiento);
  tarjetas de métricas responsivas en mesas (el usuario las rechazó:
  el grid ya comunica el estado); lista de 1 columna para productos
  (Menulux usa grid de fotos y el usuario prefirió ese referente).
