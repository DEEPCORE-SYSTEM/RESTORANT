---
name: ui-ux-flujo-negocios
description: >-
  Guía integral de diseño UI/UX y flujos de negocio para el sistema de restaurante POS & ERP.
  Usar cuando se creen, modifiquen o auditen interfaces de usuario (mesas, POS tablet/móvil,
  pantallas KDS de cocina/barra, caja y pagos) o cuando se implemente y valide la lógica de negocio
  (ciclo de pedidos, comandas, turnos de caja, división de cuentas, facturación SUNAT e inventario).
---

# Skill: UI/UX y Flujo de Negocios para Restaurante (POS & ERP)

Esta skill establece las directrices obligatorias de diseño UI/UX y las reglas operativas de negocio del sistema, asegurando coherencia visual, usabilidad bajo presión en el restaurante y solidez en los procesos financieros y de producción.

---

## 1. Principios Fundamentales de UI/UX

El sistema vive en un entorno exigente: salón con ruido, tablets manipuladas con rapidez, cocina con calor y luz variable, y puestos de caja donde un error numérico genera pérdidas.

1. **El estado manda:** El estado crítico de cada vista (mesa libre/ocupada/reservada, comanda pendiente/preparando/lista, caja abierta/cerrada) debe identificarse en menos de un segundo sin necesidad de leer texto.
2. **Diseñado para dedos y distancia:**
   - **Salón (Meseros / Tablets / Móviles):** Touch targets mínimos de **44×44px**, botones de acción rápida, steppers grandes (`+` / `-`), catálogo táctil.
   - **Cocina y Barra (KDS en pantallas grandes ≥1.5m):** Tipografía display grande (≥24px), contraste extremo WCAG AAA (≥7:1), tarjetas con bordes cromáticos según tiempo transcurrido.
3. **Identidad visual cálida y profesional:**
   - Color primario de acento: **Terracota / Brick-Red** (`#c2410c` / `#9a3412`) para reflejar el carácter artesanal de la pizzería y café.
   - Prohibido el estilo AdminLTE genérico (azules planos sin carácter), glassmorfismo decorativo o tablas ERP saturadas sin jerarquía.
4. **Silencio activo:** Solo resaltar lo urgente o crítico (alertas, demoras de cocina, descuadres de caja). Lo neutro permanece en escala de grises suaves.
5. **Compatibilidad Desktop y Mobile-First:**
   - Las interfaces de escritorio deben permanecer intactas.
   - Toda adaptación móvil debe implementarse bajo media queries `@media (max-width: 767px)` y `@media (max-width: 575px)` en archivos CSS dedicados ([resources/css/app.css](file:///home/byt/Documents/SISTEMAS/RESTORANT/resources/css/app.css) y [resources/css/pago.css](file:///home/byt/Documents/SISTEMAS/RESTORANT/resources/css/pago.css)).
   - **Regla dura:** Nunca renombrar o eliminar IDs o clases CSS que consume JavaScript (por ejemplo en `scripts-pago.blade.php`, modales o peticiones AJAX).

Consulta las guías detalladas de diseño:
- [Guía de UI/UX y Sistema de Diseño](./references/ui-ux-guidelines.md)
- [Especificación de Responsividad Móvil (Menulux)](./references/responsive-movil.md)

---

## 2. Flujos de Negocio y Reglas Operativas

El ciclo de vida del negocio sigue una máquina de estados estricta y sincronizada:

```
[ Salón / Móvil ]           [ KDS Cocina/Barra ]          [ Caja & Facturación ]
Mesa Libre                  Área: Cocina / Barra          Turno Abierto (Arqueo)
       ↓                             ↓                             ↓
Abrir Pedido (Borrador)  →   Comanda Pendiente      →    Solicitar Cuenta
       ↓                             ↓                             ↓
Agregar Ítems / Notas    →   Comanda Preparando     →    Dividir Cuenta (Opcional)
       ↓                             ↓                             ↓
Enviar a Cocina          →   Comanda Lista          →    Procesar Pago (Mixto)
                                                                   ↓
                                                         Comprobante SUNAT
                                                                   ↓
                                                         Descontar Stock (Kardex)
                                                                   ↓
                                                         Mesa Liberada (Automática)
```

### Reglas Clave por Módulo:

### A. Mesas y Salón
- **Estados de Mesa:** `libre` (verde), `ocupada` (ladrillo / rojo), `reservada` (ámbar), `finalizada` (azul/gris en espera de limpieza o cierre).
- **Operaciones:** Al ocupar una mesa se crea o vincula un pedido activo. Al cobrar la totalidad del pedido, un listener ([ActualizarEstadoMesaListener.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Listeners/ActualizarEstadoMesaListener.php)) libera la mesa automáticamente.

### B. Pedidos y KDS (Cocina y Barra)
- **División por Producción:** Al pulsar "Enviar a Cocina", [GenerarComandasPorAreaService.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Services/GenerarComandasPorAreaService.php) desglosa los ítems según `producto.area_produccion`:
  - `cocina` → Pantalla de Cocina ([CocinaController.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Http/Controllers/CocinaController.php)).
  - `barra` → Pantalla de Barra ([BarraController.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Http/Controllers/BarraController.php)).
- **Ciclo de Comanda:** Cada ítem o comanda transita de `pendiente` → `preparando` → `listo`.

### C. Caja, Turnos y Pagos
- **Control de Turno:** Nadie puede procesar cobros sin un turno abierto con desglose de billetes de apertura ([TurnoCajaService.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Services/TurnoCajaService.php)).
- **División de Cuentas:** Soporta división equitativa (monto en partes iguales) y división por ítems seleccionados ([DivisionCuentaService.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Services/DivisionCuentaService.php)).
- **Cierre y Cuadre:** El sistema calcula `monto_esperado = apertura + ventas_efectivo - gastos_caja` y compara contra el efectivo contado, registrando faltantes o sobrantes.

### D. Facturación Electrónica SUNAT (Perú)
- **Comprobantes:** Boleta de Venta, Factura Electrónica y Nota de Venta interna.
- **Validaciones:** Factura exige RUC válido de 11 dígitos y razón social. Boleta sobre cierto umbral legal exige DNI (8 dígitos).
- **Firma y Envío:** Procesado mediante [GreenterService.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Services/GreenterService.php), almacenando XML firmado, CDR de SUNAT y generando QR normativo.

### E. Inventario y Auditoría
- **Stock:** Al registrarse el pago, [DescontarInventarioListener.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Listeners/DescontarInventarioListener.php) descuenta el inventario bajo transacción con bloqueo pesimista (`lockForUpdate`).
- **Trazabilidad:** Cualquier anulación de pedido o descuento especial requiere permisos Spatie (`can:anular pedidos`, `can:aplicar descuentos`) y se asienta en la tabla `auditoria`.

Consulta las especificaciones de flujo:
- [Ciclo de Pedidos y KDS](./references/flujo-pedidos-kds.md)
- [Flujo de Caja, Pagos y SUNAT](./references/flujo-caja-sunat.md)
- [Inventario, Compras y Auditoría](./references/flujo-inventario-auditoria.md)

---

## 3. Checklist de Validación para Nuevas Funcionalidades

Antes de dar por completado un cambio en UI o en flujo de negocio, verifica:

1. [ ] **¿Cumple con la escala táctil?** Botones y blancos de clic en vistas de mesero tienen al menos 44×44px.
2. [ ] **¿Mantiene el contraste en cocina/barra?** Textos en pantallas KDS legibles a ≥1.5m con alto contraste.
3. [ ] **¿Rompe el escritorio?** Cualquier regla CSS responsiva está encapsulada en `@media (max-width: 767px)` en `app.css` o `pago.css`.
4. [ ] **¿Verifica JavaScript?** No se alteraron IDs o clases utilizadas por scripts de cobro o modales.
5. [ ] **¿Protegido por permisos y transacciones?** Rutas sensibles usan middleware Spatie (`can:...`) y operaciones críticas de BD usan `DB::transaction()`.
6. [ ] **¿Compilación Blade limpia?** Ejecutar `php artisan view:cache` para validar sintaxis de plantillas.
