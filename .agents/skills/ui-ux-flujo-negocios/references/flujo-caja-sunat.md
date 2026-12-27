# Flujo de Negocio: Turnos de Caja, Cobranza y Facturación SUNAT

Este documento rige la operativa monetaria, arqueos de apertura/cierre, división de cuentas y emisión fiscal en el sistema.

---

## 1. Ciclo de Vida del Turno de Caja

Implementado en [TurnoCajaService.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Services/TurnoCajaService.php):

1. **Apertura de Turno:**
   - Requiere permiso `can:abrir caja`.
   - Se debe registrar obligatoriamente el arqueo de billetes y monedas (`billetes_apertura`) y el `monto_apertura`.
   - El cajero queda vinculado al turno activo; no es posible procesar pagos sin un turno vigente.
2. **Operaciones durante el Turno:**
   - Registro de pagos con vinculación a `turno_caja_id`.
   - Registro de egresos menores de caja chica ([GastosController.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Http/Controllers/GastosController.php)) con categoría y sustento.
3. **Cierre de Turno y Conciliación:**
   - Requiere permiso `can:cerrar caja`.
   - El servicio ejecuta `obtenerResumenCerrar()`:
     $$\text{Monto Esperado} = \text{Monto Apertura} + \sum \text{Ventas en Efectivo} - \sum \text{Gastos de Caja}$$
   - Se compara contra el conteo físico declarado por el cajero.
   - Se calcula y persiste la `diferencia`:
     - Positivo = Sobrante de caja.
     - Negativo = Faltante de caja.

---

## 2. Modalidades de División de Cuentas

Gestionado en [DivisionCuentaService.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Services/DivisionCuentaService.php):

1. **División en Partes Iguales:**
   - Se divide el total pendiente entre $N$ personas.
   - Cada pago parcial emite un comprobante o ticket independiente y descuenta el saldo pendiente del pedido.
2. **División por Ítems Consumidos:**
   - Los comensales eligen ítems específicos del pedido.
   - El servicio calcula subtotal, impuesto proporcional y descuento aplicado para esa porción de consumo.
   - El pedido permanece en `parcialmente_pagado` hasta que el último ítem sea saldado.

---

## 3. Facturación Electrónica SUNAT (Perú)

Controlado en [GreenterService.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Services/GreenterService.php):

- **Tipos de Documento:**
  - `01` - **Factura Electrónica:** Requiere cliente con RUC válido (11 dígitos, validado vía [ConsultaDocumentoService.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Services/ConsultaDocumentoService.php)), razón social y dirección fiscal.
  - `03` - **Boleta de Venta Electrónica:** Para consumidor final. Si supera el límite legal (S/ 700), exige DNI de 8 dígitos.
  - `00` - **Nota de Venta:** Comprobante interno administrativo sin valor tributario.
- **Flujo UBL 2.1:**
  1. Construcción de objeto `Invoice` con ítems, afectación al IGV (código `10` gravado op. onerosa), ICBPER si aplica a bolsas plásticas.
  2. Firma digital mediante certificado digital `.pem` o `.pfx`.
  3. Envío al Web Service SOAP de SUNAT / OSE.
  4. Recepción de CDR (Constancia de Recepción) y persistencia del código hash y respuesta SUNAT.
  5. Generación de código QR normativo y ticket térmico de 80mm vía [TicketService.php](file:///home/byt/Documents/SISTEMAS/RESTORANT/app/Services/TicketService.php).
