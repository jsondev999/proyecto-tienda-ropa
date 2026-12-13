# Guía Oficial de Diseño UI/UX y Wireframes — SYSELL Web v2.0

**Proyecto:** SYSELL Web — Sistema de Gestión Comercial para Tienda de Ropa para Varón (*Machi's*, Tacna)  
**Revisión Documental:** v2.2 | **Actividad Entry Gate:** `S0-03`  
**Contrato API Vinculado:** [`docs/api/openapi.yaml`](../api/openapi.yaml)  
**Maquetación Interactiva Fiel:** [`maquetacion/index.html`](../../maquetacion/index.html)

---

## 1. Design System y Tokens Visuales (WCAG 2.1 AA)

### Paleta de Color Oficial

| Token CSS | Valor HEX | Uso en Interfaz | Contraste |
|---|---|---|---|
| `--bg-canvas` | `#F7F6F2` | Fondo alabastro de aplicación (descansa la vista en jornadas de tienda) | Base clara |
| `--bg-surface` | `#FFFFFF` | Tarjetas KPI, tablas, modales y barra lateral | Superficie |
| `--border-subtle` | `#E4E2DC` | Bordes de 1 px entre tarjetas, filas y controles | Sutil |
| `--ink-primary` | `#111827` | Títulos, importes monetarios, SKUs y texto principal | `16.4:1` sobre blanco |
| `--ink-secondary` | `#4B5563` | Subtítulos, encabezados de tabla y metadatos | `7.1:1` sobre blanco |
| `--brand-primary` | `#0F3D5E` | Azul sastrería — botones primarios, indicador activo y enlaces clave | `10.8:1` con texto blanco |
| `--status-ok` | `#166534` / `#DCFCE7` | Stock óptimo, venta `COMPLETADA` | `>= 5.8:1` |
| `--status-warn` | `#92400E` / `#FEF3C7` | Stock bajo (`<= stock_minimo`) | `>= 6.1:1` |
| `--status-danger` | `#991B1B` / `#FEE2E2` | Agotado (`0`), venta `ANULADA`, cuenta `BLOQUEADA` | `>= 6.4:1` |

### Tipografía y Estándar Web (Modern Web Guidance)

- **Fuentes:** `Plus Jakarta Sans` (títulos `H1`–`H3`), `Inter` (tablas y formularios) y `JetBrains Mono` con `font-variant-numeric: tabular-nums` en SKUs, tickets y soles (`S/`).
- **Componentes nativos accesibles:**
  - Modales implementados exclusivamente con `<dialog>` + `showModal()`, `closedby="any"` (o `closerequest` en acciones destructivas como anular venta) y `overscroll-behavior: contain`.
  - Tablas en regiones desplazables `<div tabindex="0" role="region">` con `container-type: inline-size` y apilado responsive en `@container (width < 640px)`.
  - Pestañas con `role="tablist"`, `aria-selected` e indicador inferior geométrico (`border-block-end: 3px`) sin depender solo del color.

---

## 2. Arquitectura de Navegación por Rol (`RF-07`, `RF-08`, `RF-67`)

| Rol / Acceso | Vistas Habilitadas en Sidebar / Header | Restricciones Estrictas |
|---|---|---|
| **ADMINISTRADOR** | Resumen, Inventario Multilocal, Movimientos (Kardex), Mostrador POS, Historial de Ventas, Catálogos Maestros, Reportes, Auditoría (`INSERT ONLY`), Usuarios + enlace público **Catálogo Público**. | Acceso total; reautenticación de clave al anular ventas (`DS-08`). |
| **VENDEDOR** | Mostrador POS (inicio), Inventario Multilocal (solo consulta), Historial de Ventas (filtrado a su `local_id`) + enlace **Catálogo Público**. | Sin acceso a precios de costo (`precio_compra` oculto), ajustes Kardex, anulación, reportes gerenciales, auditoría ni usuarios (`HTTP 403` si intenta forzar ruta). |
| **Público (Sin Login)** | Vitrina **Catálogo Digital Público** (`GET /api/v1/catalogo/*`) + enlace **Acceso Personal**. | Solo lectura informativa con disponibilidad en **Local 1** y **Local 2**; **sin pasarela de pagos ni carrito e-commerce**. |

---

## 3. Wireframes Estructurales de las Vistas Clave

### A. Panel de Resumen y Alertas (`ADMINISTRADOR`)
```text
+-------------------------------------------------------------------------+
| [Logo Machi's]  Panel de Control       [Ver Catálogo Público] [admin v] |
+------------+------------------------------------------------------------+
| - Resumen  | [Unidades L1+L2]  [Bajo/Agotado]  [Ventas Hoy] [Kardex Hoy]|
| - Invent.  |------------------------------------------------------------|
| - Kardex   | ALERTAS DE REPOSICIÓN MULTILOCAL (RF-77)                   |
| - Mostrador|  • Camisa Oxford Blanca (M) | L1: 1 u. (Bajo) | L2: 14 u.  |
| - Ventas   |    Sugerencia: Trasladar desde L2        [Trasladar -> L1] |
| - Catálogos|------------------------------------------------------------|
| - Reportes | ÚLTIMOS MOVIMIENTOS DE KARDEX (Entradas / Salidas)         |
| - Auditoría|  • INGRESO  | Pantalón Chino Negro (32) | +12 u. | Local 1 |
| - Usuarios |  • TRASLADO | Polo Pima Vino (L)        | -4/+4  | L2->L1  |
+------------+------------------------------------------------------------+
```

### B. Inventario Multilocal + Movimientos Kardex (`RF-15..25`, `RF-74..77`)
```text
+-------------------------------------------------------------------------+
| Inventario Multilocal                   [+ Registrar Movimiento] [+ Nueva]|
| [Buscar SKU/Nombre...] [Categoría v] [Talla v] [Color v] [Estado v]     |
|-------------------------------------------------------------------------|
| Prenda / Variante       | SKU           | L1 | L2 | Tot | P.Venta | Est |
| Camisa Oxford Blanca M  | CAM-OXF-BCO-M |  1 | 14 |  15 | S/ 95.0 | Bajo|
| Polo Pima Azul Marino L | POL-PIM-AZM-L |  9 |  6 |  15 | S/ 69.0 | Opt.|
+-------------------------------------------------------------------------+
```

### C. Mostrador POS Declarativo sin Pasarela Online (`RF-40..50`, `RF-76`)
```text
+---------------------------------------+---------------------------------+
| Buscar SKU o Prenda [_______________] | VENTA EN MOSTRADOR — Local 1    |
| [Card: Camisa Oxford M  S/95  (1 u.)] | 1x Camisa Oxford M      S/ 95.0 |
| [Card: Jean Slim Negro 32 S/139(6 u.)]| Descuento (S/): [ 0.00 ]        |
|                                       | TOTAL A REGISTRAR:     S/ 95.00 |
|                                       | [Registrar Cobro y Ticket ->]   |
+---------------------------------------+---------------------------------+
Modal Cobro Declarativo (<dialog>):
  * Desglose manual (sin pasarela bancaria): [Efectivo] + [Yape/Plin/Tarj.]
  * Recibido S/ 100.00 -> Vuelto calculado: S/ 5.00
  * Genera TICK-L1-XXXXXX (Control Interno — Sin validez tributaria SUNAT)
```

### D. Catálogo Digital Público (`360px` – `1280px`, `RF-67..72`)
```text
+-------------------------------------------------------------------------+
| MACHI'S — Indumentaria Masculina     [Buscar...]  [Acceso Personal ->]  |
| [Todas] [Camisas] [Pantalones] [Polos] [Ternos]   [Talla v] [Color v]   |
|-------------------------------------------------------------------------|
| [Tarjeta 1: Camisa Oxford Slim]   [Tarjeta 2: Pantalón Chino]           |
|  Previsualización color HEX        Previsualización color HEX           |
|  S/ 95.00                          S/ 129.00                            |
|  Local 1: Disp. | Local 2: Disp.   Local 1: Disp. | Local 2: Agotado    |
|  [Ver disponibilidad y WhatsApp]   [Ver disponibilidad y WhatsApp]      |
+-------------------------------------------------------------------------+
```

---

## 4. Criterios de Validación Ligera para Tasks UI/UX (`S0-03` + Sprint 1–4)

1. **Cero botones de simulación:** Ninguna pantalla incluye toggles artificiales de error, offline o cambio rápido de rol; todo cambio usa los controles reales del dominio.
2. **Responsividad sin desbordamiento:** Cero scroll horizontal en **`360 px`**, **`768 px`** y **`1280 px`**.
3. **Semántica y teclado:** Tablas navegables, `<dialog>` con `Esc` + cierre por backdrop, pestañas con `aria-selected` y contraste WCAG 2.1 AA verificado.
