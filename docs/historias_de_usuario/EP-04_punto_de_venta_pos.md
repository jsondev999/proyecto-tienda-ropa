# Épica 04: Punto de Venta (POS), Pagos Mixtos, Tickets Internos y Anulación

> **Módulo:** M3 — Registro y Gestión de Ventas  
> **Requisitos Trazables:** `RF-21`, `RF-40` a `RF-53`, `RF-76` | `RNF-04`, `RNF-05`, `RNF-08`, `RNF-11`, `RNF-14`  
> **Casos de Uso:** `CU-08`, `CU-09`, `CU-11`, `CU-12` | **Diagramas:** `DS-03`, `DS-08`  
> **Paquete EDT Relacionado:** `1.3.3.4 Terminal POS, Pagos Mixtos, Tickets Internos y Anulación`  

---

## Historia de Usuario: HU-09
### Título: Terminal de Venta Rápida (POS), Carrito, Descuentos y Descuento Atómico ACID

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-09` |
| **Rol Principal** | Vendedor / Administrador |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 8 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 3 |
| **Requisitos Cubiertos** | `RF-21`, `RF-40` a `RF-44`, `RF-47` |
| **Dependencias** | `HU-04`, `HU-06` |

### 1. Narrativa
```text
Como Vendedor en mostrador,
Quiero escanear prendas por código de barras o SKU, gestionar cantidades y descuentos en el carrito y confirmar la venta con descuento atómico de stock,
Para completar cada transacción en menos de 1 minuto sin riesgos de sobreventa ni manipulación de precios.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Carrito y cálculo exacto de descuentos en servidor (`RF-40` a `RF-44`)
* **Dado** que el Vendedor agrega prendas al carrito (ej. S/ 100.00 + S/ 50.00) y aplica un descuento autorizado del 10% (S/ 15.00),
* **Cuando** confirma la venta mediante `POST /api/v1/ventas`,
* **Entonces** el backend obtiene `precio_venta` y `precio_compra` directamente desde `productos` (mitigando OWASP API3), calcula `subtotal = 150.00`, `descuento = 15.00`, `total = 135.00` y persiste la venta con `estado = 'COMPLETADA'`.

#### Escenario 2: Descuento atómico y bloqueo de stock insuficiente (`RF-21`, `RF-47`)
* **Dado** que una variante tiene 3 unidades en Local 1,
* **Cuando** se intenta vender 4 unidades o dos terminales intentan vender la última unidad simultáneamente,
* **Entonces** el bloqueo pesimista (`SELECT ... FOR UPDATE`) impide el saldo negativo y retorna `HTTP 400 Bad Request` con `ROLLBACK` íntegro.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Dominio:** Agregado `Venta`, `DetalleVenta`, Value Object `Dinero`, `VentaRepositoryInterface`.
* **Aplicación:** `RegistrarVentaCommand` / `RegistrarVentaHandler`.
* **Infraestructura:** `DB::transaction()` en MySQL InnoDB afectando `ventas`, `detalle_ventas`, `pagos_venta`, `inventario` y `auditoria`.
* **Presentación:** `POST /api/v1/ventas`, `TerminalPosView.tsx` con soporte táctil y lector de códigos de barras.

---

## Historia de Usuario: HU-10
### Título: Liquidación Multitendencia de Medios de Pago Mixtos y Cálculo de Vuelto

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-10` |
| **Rol Principal** | Vendedor / Administrador |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 5 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 3 |
| **Requisitos Cubiertos** | `RF-45`, `RF-46` |
| **Dependencias** | `HU-09` |

### 1. Narrativa
```text
Como Vendedor,
Quiero registrar de forma declarativa el desglose de medios de pago utilizados en tienda (Efectivo, Yape, Plin, Tarjeta Débito/Crédito) y calcular el vuelto automáticamente en efectivo,
Para llevar el control exacto del movimiento comercial de la tienda sin necesidad de integraciones con pasarelas de pago online.
```

> **Nota de Dominio:** El sistema actúa como registro interno de mercadería y ventas para control del propietario; no procesa cobros con pasarelas bancarias en línea ni datáfonos API (el usuario digita declarativamente el monto y código de referencia cuando corresponde).

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Pago combinado mixto (`RF-45`)
* **Dado** una venta por S/ 130.00,
* **Cuando** el Vendedor registra S/ 80.00 en Efectivo (recibido S/ 100.00, vuelto S/ 20.00) y S/ 50.00 con Yape (referencia `482910`),
* **Entonces** el backend verifica que `SUM(pagos.monto) == total` (130.00) y persiste ambas filas en `pagos_venta` incluyendo `monto_recibido` y `vuelto`.

#### Escenario 2: Rechazo de pago incompleto (`RF-46`)
* **Dado** que la suma de medios de pago no cubre el total exigible o el efectivo recibido es menor al importe en efectivo,
* **Cuando** se intenta confirmar la venta,
* **Entonces** el sistema bloquea la confirmación con `HTTP 422 Unprocessable Entity` indicando el saldo pendiente.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Dominio:** Entidad `PagoVenta` (`metodoPagoId`, `monto`, `montoRecibido`, `vuelto`, `referencia`).
* **Infraestructura:** Tablas `metodos_pago` y `pagos_venta`.
* **Presentación:** Modal de cobro mixto con calculadora rápida de denominaciones y vuelto destacado.

---

## Historia de Usuario: HU-11
### Título: Emisión, Impresión Térmica/PDF y Envío Digital de Tickets Internos (Sin SUNAT)

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-11` |
| **Rol Principal** | Vendedor / Administrador |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 5 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 3 |
| **Requisitos Cubiertos** | `RF-48` a `RF-50`, `RF-76` |
| **Dependencias** | `HU-10` |

### 1. Narrativa
```text
Como Vendedor,
Quiero emitir automáticamente un ticket digital interno con correlativo único, imprimirlo en formato térmico/PDF o enviarlo por WhatsApp/correo,
Para entregar respaldo claro al cliente sin dependencias tributarias de SUNAT.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Ticket interno correlativo sin valor tributario (`RF-48`, `RF-76`)
* **Dado** una venta confirmada en Local 1,
* **Cuando** se genera el comprobante,
* **Entonces** el sistema asigna un correlativo único con formato `TICK-L1-XXXXXX` (ej. `TICK-L1-000145`), detalla tienda, vendedor, prendas, descuentos, medios de pago/vuelto e incluye obligatoriamente la leyenda `"Comprobante de Control Interno — Sin Valor Tributario"`.

#### Escenario 2: Salida térmica 80mm/58mm, PDF y WhatsApp (`RF-49`, `RF-50`)
* **Dado** el ticket generado,
* **Cuando** el Vendedor elige Imprimir, Descargar PDF o Enviar por WhatsApp/correo,
* **Entonces** el sistema renderiza el formato solicitado o abre el enlace seguro de envío al celular/correo del comprador.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Aplicación:** `GenerarTicketPdfQuery`.
* **Infraestructura:** `TicketGeneratorService` (DomPDF / plantilla CSS térmica 80mm y 58mm).
* **Presentación:** Modal post-venta con botones Imprimir, PDF y WhatsApp.

---

## Historia de Usuario: HU-12
### Título: Historial de Ventas y Anulación Supervisada por Administrador

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-12` |
| **Rol Principal** | Administrador (anulación) / Vendedor (consulta local) |
| **Prioridad MoSCoW** | **SHOULD HAVE** |
| **Estimación** | 5 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 3 |
| **Requisitos Cubiertos** | `RF-51` a `RF-53` |
| **Dependencias** | `HU-11`, `HU-18` |

### 1. Narrativa
```text
Como Administrador,
Quiero consultar el historial completo de ventas y anular transacciones justificadas revalidando mi contraseña,
Para restituir el inventario de forma atómica y conservar trazabilidad forense completa.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Consulta filtrada con aislamiento por rol (`RF-51`, `RF-52`)
* **Dado** un Vendedor de Local 1 consultando `GET /api/v1/ventas`,
* **Cuando** filtra por fecha o ticket,
* **Entonces** solo visualiza las ventas de su local (`local_id = 1`, prevención IDOR); el Administrador visualiza ambos locales y su estado (`COMPLETADA` / `ANULADA`).

#### Escenario 2: Anulación exclusiva con reautenticación y bloqueo pesimista (`RF-53`, `DS-08`)
* **Dado** una venta con `estado = 'COMPLETADA'`,
* **Cuando** el Administrador envía `PATCH /api/v1/ventas/{id}/anular` con `motivo` obligatorio y su `password_confirmacion` válida,
* **Entonces** dentro de `START TRANSACTION` con `SELECT ... FOR UPDATE` el sistema actualiza `ventas` (`estado = 'ANULADA'`, `motivo_anulacion`, `anulado_por`, `anulado_en`), restituye `inventario.stock_actual`, asienta `ANULACION_VENTA` en `ajustes_inventario` y graba `ANULAR_VENTA` en `auditoria`. Si ya estaba anulada responde `HTTP 409 Conflict`.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Aplicación:** `AnularVentaCommand` / `AnularVentaHandler`, `ListarHistorialVentasQuery`, `ObtenerDetalleVentaQuery`.
* **Infraestructura:** Transacción ACID en `ventas`, `inventario`, `ajustes_inventario` y `auditoria`.
* **Presentación:** `HistorialVentasView.tsx` y modal de anulación con confirmación de contraseña Admin.
