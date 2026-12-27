# Especificación de Responsividad Móvil (Patrón Menulux / Toast)

Esta guía detalla la implementación técnica para la experiencia móvil (pantallas de 360px a 430px en orientación vertical) de meseros y cajeros, basada en la especificación [2026-07-06-responsive-movil-design.md](file:///home/byt/Documents/SISTEMAS/RESTORANT/docs/superpowers/specs/2026-07-06-responsive-movil-design.md).

---

## 1. Reglas Duras de Implementación

- **El escritorio no se toca:** Todos los cambios visuales para teléfonos deben residir dentro de `@media (max-width: 767px)` y `@media (max-width: 575px)`.
- **Integridad JavaScript:** NUNCA modificar ni remover identificadores `#id` ni clases CSS consumidas por `scripts-pago.blade.php`, controladores de modales o peticiones AJAX (ejemplos: `.monto-cuenta-*`, `#cliente_id`, `.metodo-pago-cuenta`, `.btn-agregar-producto`).
- **Ubicación de estilos:** Todo el CSS responsivo se escribe en [resources/css/app.css](file:///home/byt/Documents/SISTEMAS/RESTORANT/resources/css/app.css) y [resources/css/pago.css](file:///home/byt/Documents/SISTEMAS/RESTORANT/resources/css/pago.css). Se prohíbe CSS inline en vistas Blade.

---

## 2. Layouts Responsivos por Módulo

### A. Mesas (`resources/views/mesas/index.blade.php`)
- **Métricas:** En pantallas `< 768px`, las tarjetas superiores de métricas (`.mesas-dashboard`) se ocultan con `display: none;` para que el mesero acceda inmediatamente al plano de mesas.
- **Grid de Mesas:**
  - Configurado en `repeat(auto-fill, minmax(110px, 1fr))` o 2–3 columnas compactas.
  - **Tile de Mesa Ocupada:** Muestra número de mesa grande, monto acumulado en soles (`S/ 85.50`), nombre del mesero y hora de apertura.
  - **Tile de Mesa Libre:** Número de mesa + etiqueta *"Libre"* con fondo neutro y acento verde.
- **Filtros de Área:** Barra horizontal deslizable con chips (`Salón Principal`, `Terraza`, `Barra`).

### B. POS de Pedidos (`resources/views/pedidos/pos.blade.php`)
- **Cabecera compacta:** Una sola fila fija con botón atrás + "Mesa N" + total acumulado + estado.
- **Selector de Categorías:** Chips horizontales táctiles con `overflow-x: auto; white-space: nowrap;`.
- **Grid de Catálogo:**
  - 2 a 3 columnas con foto de plato, nombre truncado a 2 líneas y precio destacado.
  - Descripciones largas y etiquetas secundarias ocultas en móvil para maximizar espacio.
- **Carrito Desplegable:**
  - El catálogo utiliza el 100% del viewport vertical.
  - Una barra inferior fija (bottom sheet trigger) muestra el total acumulado y número de ítems.
  - Al pulsar la barra inferior, se expande un panel a pantalla completa con:
    - Lista de ítems pedidos con steppers `+` / `-` de ≥44px.
    - Campo de observaciones/notas por plato.
    - Botón verde ancho fijo inferior: *"Enviar a Cocina"*.

### C. Módulo de Pago (`resources/views/caja/pago.blade.php`)
- Total general destacado en la parte superior con tipografía prominente.
- Resumen de ítems colapsable (acordeón cerrado por defecto mostrando solo el total).
- Métodos de pago (Efectivo, Tarjeta, Yape/Plin) distribuidos como botones de bloque grande tipo tarjeta.
- Modales de división de cuenta y creación de cliente adaptados a pantalla completa en teléfonos.
