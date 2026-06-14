# Product

## Register

product

## Users

**Admin / dueño** — accede desde PC, gestiona productos, reportes, configuración, usuarios. Necesita densidad informativa y claridad en los números.

**Meseros** — operan desde tablet en el salón. Flujo principal: ver mesas → abrir pedido → añadir productos → confirmar. El diseño debe ser táctil, con blancos de clic generosos y estados de mesa ultra-legibles de un vistazo.

**Cocinero** — pantalla de TV o monitor grande a ≥1.5m de distancia. Necesita tipografía display grande, contraste extremo, y estados de comanda (pendiente / preparando / listo) diferenciados por color y tamaño, no solo por etiqueta.

**Cajero** — PC de escritorio. Maneja el POS, pagos, historial de caja. Flujo lineal y rápido; errores de caja son costosos, por lo que los mensajes de confirmación deben ser claros.

## Product Purpose

Sistema POS y de gestión completa para una pizzería y café: pedidos en sala, cocina, barra, caja, inventario, compras, reportes y configuración. El sistema vive dentro del restaurante durante el servicio, bajo presión de tiempo y en ambientes con ruido y luz variable. La UI debe reducir fricción, no añadirla.

## Brand Personality

Cálido, artesanal, eficiente. Como la pizzería misma: ambiente acogedor y con carácter, pero servicio rápido y sin confusión.

## Anti-references

- AdminLTE genérico (azul/gris, sin identidad, lo que el sistema es ahora)
- Bootstrap puro sin personalizar (botones azul default, cards con borde gris 1px)
- Glassmorfismo decorativo (el login ya lo usa como un reflejo del 2022)
- ERP denso sin jerarquía (tablas sin espacio, todo del mismo peso visual)

## Design Principles

1. **El estado manda** — En cada pantalla, el estado más importante (mesa libre/ocupada, comanda pendiente/lista, caja abierta/cerrada) debe ser legible en menos de un segundo, sin leer texto.
2. **Un idioma visual, todas las pantallas** — Mismos botones, mismos colores de estado, mismo vocabulario de badges de dashboard a cocina. El equipo no debería necesitar reaprender la UI en cada rol.
3. **Diseñado para los dedos y la distancia** — Targets táctiles ≥44px en interfaces de mesero; tipografía ≥24px en la pantalla de cocina. El sistema opera bajo presión.
4. **La marca es el color, no la estructura** — El brick-red del restaurante hace la identidad. La estructura (sidebar, cards, tabla) se mantiene familiar y predecible.
5. **Silencio activo** — Solo resaltar lo urgente. Estados neutros en tono, estados críticos en color. No todo puede ser importante.

## Accessibility & Inclusion

- WCAG 2.1 AA como mínimo. Body text ≥4.5:1, large text ≥3:1.
- Kitchen display: apuntar a AAA (≥7:1) dado el uso a distancia y bajo luz ambiental variable.
- Reduced motion: todas las transiciones tienen fallback instant/crossfade.
- Touch targets ≥44×44px en vistas de mesero (tablet).
- No depender solo del color para comunicar estado: siempre acompañar con icono o texto.
