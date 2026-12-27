# Guía de UI/UX y Sistema de Diseño para Restaurante

Esta guía compila los estándares de interfaz gráfica, tipografía, paleta de colores y ergonomía física para el sistema.

---

## 1. Paleta de Colores y Tokens Visuales

El sistema evita el estilo "AdminLTE genérico" (azules fríos por defecto) y adopta una paleta inspirada en pizzería/cafetería artesanal:

| Nombre | Token Hex | Uso / Semántica |
| :--- | :--- | :--- |
| **Brand Primary (Brick Red)** | `#c2410c` (`orange-700`) / `#9a3412` (`orange-800`) | Botones principales, acentos de marca, mesa ocupada, header activo. |
| **Accent Warm (Amber)** | `#d97706` (`amber-600`) / `#b45309` | Estado "En preparación", mesas reservadas, alertas de atención. |
| **Success (Verde)** | `#16a34a` (`green-600`) / `#15803d` | Mesa libre, comanda lista, pago completado, confirmación. |
| **Danger / Alerta** | `#dc2626` (`red-600`) / `#b91c1c` | Anulaciones, faltantes de caja, comanda demorada (>20 min). |
| **Neutral Dark (Fondo KDS)** | `#111827` (`gray-900`) / `#1f2937` (`gray-800`) | Fondo de alto contraste para pantallas de cocina y barra. |
| **Neutral Surface (Salón/POS)** | `#f8fafc` (`slate-50`) / `#ffffff` | Fondo de salón, tarjetas limpias, bordes sutiles `#e2e8f0`. |

---

## 2. Tipografía y Escalas según Entorno

- **Salón (Meseros / Tablets 10"):**
  - Títulos de mesa y totales: `1.25rem` – `1.5rem` (semi-bold / bold).
  - Nombres de platos: `1rem` – `1.125rem` legible con luz variable.
  - Precios e insignias: `0.875rem` – `1rem`.
- **Cocina y Barra (KDS / TV ≥40" vista a ≥1.5 metros):**
  - Número de mesa / Comanda: `2rem` – `2.5rem` (`text-3xl` / `text-4xl`, bold).
  - Ítems a preparar y cantidades: `1.5rem` – `1.75rem` (`text-2xl`).
  - Notas de modificación (ej. *"SIN CEBOLLA"*): `1.25rem`, color ámbar/rojo con badge destacado.
  - Tiempo transcurrido: Temporizador display visible.
- **Caja y POS (PC de Escritorio):**
  - Desglose numérico denso pero espaciado con tabuladores claros (`font-mono` para cifras monetarias).
  - Total a pagar visible en tamaño gigante (`text-3xl`).

---

## 3. Ergonomía Táctil y Accesibilidad (WCAG)

1. **Touch Targets ≥ 44×44px:**
   - Todo botón, selector de categoría, stepper de cantidad (`+`/`-`) o fila seleccionable debe medir al menos 44px de alto y ancho utilizable.
   - Espaciado mínimo de 8px entre botones interactivos para evitar toques accidentales durante el servicio rápido.
2. **Contraste de Color:**
   - Salón y Caja: Mínimo WCAG AA (ratio ≥ 4.5:1 para texto normal, ≥ 3:1 para texto grande).
   - KDS Cocina: Mínimo WCAG AAA (ratio ≥ 7:1) contra fondo oscuro para garantizar visibilidad bajo humo, vapor y luces intensas.
3. **Indicadores No Exclusivos de Color:**
   - Todo cambio de estado cromático debe complementarse con un icono o texto explícito (ejemplo: círculo verde + palabra *"LIBRE"*, triángulo ámbar + *"PREPARANDO"*).
4. **Respeto a `prefers-reduced-motion`:**
   - Modales y transiciones de panel deben tener fallbacks instantáneos para no ralentizar la interacción táctil en dispositivos modestos.
