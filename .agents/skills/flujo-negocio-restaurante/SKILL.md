---
name: flujo-negocio-restaurante
description: >-
  Especialidad en lógica y reglas del negocio gastronómico para el sistema RESTORANT POS & ERP.
  Usar cuando se programen, refactoricen o validen procesos de: salón y mesas, ciclo de pedidos,
  enrutamiento a cocina y barra (KDS), turnos de caja, división de cuentas, facturación electrónica
  SUNAT (Greenter UBL 2.1), inventario transaccional y auditoría de seguridad.
---

# Skill: Flujo de Negocios para Restaurante (POS & ERP)

Esta skill rige los procesos operativos, financieros y fiscales del restaurante:

## Flujos Principales
1. **Mesas y Salón:** Ciclo `libre` → `ocupada` → `reservada` → `finalizada` con liberación automática post-pago vía listener.
2. **Pedidos y Producción KDS:** Separación automática de comanda por `area_produccion` (`cocina` vs `barra`) y ciclo `pendiente` → `preparando` → `listo`.
3. **Caja y Turnos:** Control estricto de apertura con desglose de billetes, pagos mixtos (Efectivo, Tarjeta, Yape/Plin), división de cuenta (partes iguales o por ítem) y conciliación de diferencias.
4. **Facturación SUNAT Perú:** Emisión de Boleta, Factura y Nota de Venta con Greenter Lite (UBL 2.1), generación de QR y tickets térmicos.
5. **Inventario y Auditoría:** Descuento de stock bajo bloqueo pesimista en base de datos (`lockForUpdate`) y registro de auditoría en acciones sensibles.

Para especificaciones detalladas, consulta:
- [Ciclo de Pedidos y KDS](../ui-ux-flujo-negocios/references/flujo-pedidos-kds.md)
- [Flujo de Caja, Pagos y SUNAT](../ui-ux-flujo-negocios/references/flujo-caja-sunat.md)
- [Inventario, Compras y Auditoría](../ui-ux-flujo-negocios/references/flujo-inventario-auditoria.md)
