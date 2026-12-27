---
name: ui-ux-restaurante
description: >-
  Especialidad en diseño de interfaces (UI), experiencia de usuario (UX), accesibilidad (WCAG)
  y adaptación móvil (Menulux/Toast) para el sistema de restaurante POS & ERP.
  Usar cuando se trabaje en vistas Blade, Tailwind CSS 4, layouts de salón, pantallas de cocina
  (KDS) y flujos táctiles para tablets y teléfonos móviles.
---

# Skill: UI/UX para Restaurante (POS & KDS)

Esta skill orienta el diseño y maquetación de interfaces ergonómicas y eficientes para el restaurante:

## Reglas Principales
1. **Identidad Visual:** Utilizar el color de marca Terracota / Brick-Red (`#c2410c` / `#9a3412`), sin recurrir a estilos genéricos de AdminLTE ni blues fríos predeterminados.
2. **Targets Táctiles:** Mínimo de **44×44px** en todos los elementos interactivos de las vistas de mesero y caja.
3. **Pantallas KDS (Cocina y Barra):** Tipografía display (≥24px), alto contraste WCAG AAA (≥7:1) contra fondo oscuro, tarjetas legibles a más de 1.5 metros.
4. **Mobile First sin alterar Desktop:** Todo estilo móvil vive dentro de `@media (max-width: 767px)` en `resources/css/app.css` y `pago.css`.
5. **No tocar clases/IDs consumidas por JS:** Respetar los selectores existentes de cobro, modales y cálculo de cuentas.

Para especificaciones detalladas, consulta:
- [Guía de UI/UX y Sistema de Diseño](../ui-ux-flujo-negocios/references/ui-ux-guidelines.md)
- [Especificación de Responsividad Móvil](../ui-ux-flujo-negocios/references/responsive-movil.md)
