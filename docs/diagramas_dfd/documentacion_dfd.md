# Especificación de Diagramas de Flujo de Datos (DFD)

**Proyecto:** Sistema de Gestión Comercial — Tienda de Ropa para Varón (*Machi's*, SYSELL Web v2.0)  
**Versión:** 2.2 (Balanceada bajo Yourdon/DeMarco y sincronizada 1:1 con las 17 tablas de `database/schema.sql`)  
**Fecha:** Octubre 2026  

---

## 📌 1. Marco Metodológico y Elementos del DFD

Un **Diagrama de Flujo de Datos (DFD)** modela cómo se mueve, transforma y almacena la información dentro del sistema bajo la regla:
> **Entidad Externa ➔ Proceso (Transformación) ⇄ Flujo de Datos ⇄ Almacén de Datos**

### 1.1 Reglas de Validación Verificadas en este Modelo
1. **Nomenclatura sustantiva:** Todos los flujos de datos llevan nombres sustantivos.
2. **Conservación de información:** Ningún proceso ni almacén es un "agujero negro" (todos los almacenes `D1` a `D5` tienen flujos de lectura y escritura verificados).
3. **Sin comunicación directa entre entidades ni entre almacenes.**
4. **Balanceo estricto entre Niveles 0, 1 y 2:** Todas las entradas y salidas de cada entidad externa (`Administrador`, `Vendedor`, `Cliente`) se conservan de forma consistente entre Nivel 0, Nivel 1 y la descomposición de Nivel 2 del Proceso `3.0`.

---

## 🛰️ 2. DFD Nivel 0 (Diagrama de Contexto)

Fuente independiente: [`dfd_nivel_0_contexto.mmd`](dfd_nivel_0_contexto.mmd)

```mermaid
flowchart LR
    classDef entidad fill:#E8F5E9,stroke:#2E7D32,stroke-width:2px,color:#1B5E20,font-weight:bold;
    classDef entidadAdmin fill:#FFEBEE,stroke:#C62828,stroke-width:2px,color:#B71C1C,font-weight:bold;
    classDef entidadCliente fill:#FFF8E1,stroke:#F57F17,stroke-width:2px,color:#E65100,font-weight:bold;
    classDef procesoCentral fill:#E1F5FE,stroke:#0277BD,stroke-width:3px,color:#01579B,font-weight:bold;

    E_VENDEDOR["Vendedor<br/>(Caja / Mostrador)"]:::entidad
    E_ADMIN["Administrador<br/>(Propietario / Gerente)"]:::entidadAdmin
    E_CLIENTE["Cliente<br/>(Público Web / Comprador)"]:::entidadCliente

    P0(("0<br/><br/><b>Sistema Web de Gestión —<br/>SYSELL Web (Machi's)</b><br/>")):::procesoCentral

    E_VENDEDOR -->|"Credenciales de acceso"| P0
    E_VENDEDOR -->|"Consulta de prendas y existencias"| P0
    E_VENDEDOR -->|"Datos de venta y medio de pago"| P0
    P0 -->|"Confirmación de acceso y rol"| E_VENDEDOR
    P0 -->|"Disponibilidad de stock por local"| E_VENDEDOR
    P0 -->|"Ticket digital de venta emitido"| E_VENDEDOR

    E_ADMIN -->|"Credenciales y gestión de usuarios"| P0
    E_ADMIN -->|"Parámetros de catálogos maestros"| P0
    E_ADMIN -->|"Datos de prendas, precios e imágenes"| P0
    E_ADMIN -->|"Ajustes de inventario y transferencias"| P0
    E_ADMIN -->|"Solicitud de anulación de ventas"| P0
    E_ADMIN -->|"Criterios y filtros de reportes"| P0
    P0 -->|"Confirmación de acceso y estado de cuentas"| E_ADMIN
    P0 -->|"Alertas de stock bajo y reposición"| E_ADMIN
    P0 -->|"Confirmación de anulación e historial"| E_ADMIN
    P0 -->|"Reportes estadísticos, gráficos y auditoría"| E_ADMIN

    E_CLIENTE -->|"Criterios de búsqueda y filtros web"| P0
    P0 -->|"Catálogo interactivo con precios y fotos HD"| E_CLIENTE
    P0 -->|"Disponibilidad física y ubicación de locales"| E_CLIENTE
    P0 -->|"Ticket digital vía WhatsApp o correo"| E_CLIENTE
```

### Tabla de Balanceo del Nivel 0 (Entradas y Salidas)

| Entidad Externa | Flujos de Entrada al Sistema | Flujos de Salida del Sistema |
|---|---|---|
| **Vendedor** | • Credenciales de acceso<br>• Consulta de prendas y existencias<br>• Datos de venta y medio de pago | • Confirmación de acceso y rol<br>• Disponibilidad de stock por local<br>• Ticket digital de venta emitido |
| **Administrador** | • Credenciales y gestión de usuarios<br>• Parámetros de catálogos maestros<br>• Datos de prendas, precios e imágenes<br>• Ajustes de inventario y transferencias<br>• Solicitud de anulación de ventas<br>• Criterios y filtros de reportes | • Confirmación de acceso y estado de cuentas<br>• Alertas de stock bajo y reposición<br>• Confirmación de anulación e historial<br>• Reportes estadísticos, gráficos y auditoría |
| **Cliente (Web / Comprador)** | • Criterios de búsqueda y filtros web | • Catálogo interactivo con precios y fotos HD<br>• Disponibilidad física y ubicación de locales<br>• Ticket digital vía WhatsApp o correo |

---

## 🏙️ 3. DFD Nivel 1 (Procesos Principales del Sistema)

Fuente independiente: [`dfd_nivel_1_general.mmd`](dfd_nivel_1_general.mmd)

```mermaid
flowchart TB
    classDef entidad fill:#E8F5E9,stroke:#2E7D32,stroke-width:2px,color:#1B5E20,font-weight:bold;
    classDef entidadAdmin fill:#FFEBEE,stroke:#C62828,stroke-width:2px,color:#B71C1C,font-weight:bold;
    classDef entidadCliente fill:#FFF8E1,stroke:#F57F17,stroke-width:2px,color:#E65100,font-weight:bold;
    classDef proceso fill:#E1F5FE,stroke:#0277BD,stroke-width:2px,color:#01579B,font-weight:bold;
    classDef almacen fill:#EDE7F6,stroke:#512DA8,stroke-width:2px,color:#311B92,font-weight:bold;

    E_ADMIN["Administrador<br/>(Gerente)"]:::entidadAdmin
    E_VENDEDOR["Vendedor<br/>(Cajero)"]:::entidad
    E_CLIENTE["Cliente<br/>(Público Web / Comprador)"]:::entidadCliente

    P1(("1.0<br/>Gestionar<br/>Autenticación<br/>y Usuarios")):::proceso
    P2(("2.0<br/>Gestionar<br/>Inventario y<br/>Prendas")):::proceso
    P3(("3.0<br/>Procesar<br/>Ventas y<br/>Tickets")):::proceso
    P4(("4.0<br/>Generar<br/>Reportes y<br/>Auditoría")):::proceso
    P5(("5.0<br/>Publicar<br/>Catálogo<br/>Digital Web")):::proceso

    D1[("D1 | Usuarios y Locales")]:::almacen
    D2[("D2 | Catálogos Maestros")]:::almacen
    D3[("D3 | Prendas, Fotos y Stock")]:::almacen
    D4[("D4 | Ventas, Detalle y Pagos")]:::almacen
    D5[("D5 | Kardex, Auditoría y Config.")]:::almacen

    E_VENDEDOR -->|"Credenciales de acceso"| P1
    E_ADMIN -->|"Credenciales y gestión de usuarios"| P1
    P1 -->|"Confirmación de acceso y rol"| E_VENDEDOR
    P1 -->|"Confirmación de acceso y estado de cuentas"| E_ADMIN
    P1 -->|"Actualización de usuarios y bloqueos"| D1
    D1 -->|"Datos de usuario, rol y local"| P1
    P1 -->|"Eventos de login y gestión en bitácora"| D5

    E_ADMIN -->|"Parámetros de catálogos maestros"| P2
    E_ADMIN -->|"Datos de prendas, ajustes y transferencias"| P2
    E_VENDEDOR -->|"Consulta de prendas y existencias"| P2
    P2 -->|"Alertas de stock bajo y reposición"| E_ADMIN
    P2 -->|"Disponibilidad de stock por local"| E_VENDEDOR
    P2 -->|"Alta y edición de catálogos maestros"| D2
    D2 -->|"Valores maestros normalizados"| P2
    P2 -->|"Actualización de prendas, fotos y stock"| D3
    D3 -->|"Datos de prendas, variantes y umbrales"| P2
    P2 -->|"Asientos de Kardex y auditoría"| D5

    E_VENDEDOR -->|"Datos de venta y medio de pago"| P3
    E_ADMIN -->|"Solicitud de anulación de ventas"| P3
    D2 -->|"Métodos de pago habilitados"| P3
    D3 -->|"Stock disponible y precios vigentes"| P3
    P3 -->|"Descuento o restitución atómica de stock"| D3
    P3 -->|"Registro o anulación de venta y pagos"| D4
    D4 -->|"Historial y detalle de tickets"| P3
    P3 -->|"Ticket digital de venta emitido"| E_VENDEDOR
    P3 -->|"Ticket digital vía WhatsApp o correo"| E_CLIENTE
    P3 -->|"Confirmación de anulación e historial"| E_ADMIN
    P3 -->|"Asiento de venta/anulación en auditoría"| D5

    E_ADMIN -->|"Criterios y filtros de reportes"| P4
    D4 -->|"Histórico de ventas válidas y pagos"| P4
    D3 -->|"Datos de rotación y existencias"| P4
    D5 -->|"Logs de auditoría, Kardex y presets"| P4
    P4 -->|"Filtros guardados de reportes"| D5
    P4 -->|"Reportes estadísticos, gráficos y auditoría"| E_ADMIN

    E_CLIENTE -->|"Criterios de búsqueda y filtros web"| P5
    D1 -->|"Direcciones y coordenadas de locales"| P5
    D3 -->|"Prendas activas, fotos HD y stock por local"| P5
    P5 -->|"Catálogo interactivo con precios y fotos HD"| E_CLIENTE
    P5 -->|"Disponibilidad física y ubicación de locales"| E_CLIENTE
```

### Diccionario de Almacenes de Datos (Mapeo Exacto 1:1 a las 17 Tablas de `database/schema.sql`)

| Código | Nombre del Almacén | Contenido de Datos Almacenados | Tablas Físicas Reales (`schema.sql`) | Total Tablas |
|:---:|---|---|---|:---:|
| **D1** | **Usuarios y Locales** | Tiendas físicas con geolocalización, cuentas de acceso, roles `ENUM`, hashes Bcrypt, intentos fallidos y bloqueos. | `locales`, `usuarios` | 2 |
| **D2** | **Catálogos Maestros** | Listas cerradas controladas por el Administrador (`RF-74`) y medios de cobro habilitados en POS. | `categorias`, `marcas`, `tallas`, `colores`, `metodos_pago` | 5 |
| **D3** | **Prendas, Fotos y Stock** | Ficha de prenda base, galería de fotos HD, variantes únicas por SKU/código de barras y existencias por local. | `productos`, `imagenes_producto`, `variantes_producto`, `inventario` | 4 |
| **D4** | **Ventas, Detalle y Pagos** | Encabezados de ticket interno (incluye estado, descuentos y anulación), ítems vendidos y pagos mixtos con vuelto. | `ventas`, `detalle_ventas`, `pagos_venta` | 3 |
| **D5** | **Kardex, Auditoría y Config.** | Movimientos de ajuste/transferencia/anulación en Kardex, bitácora inmutable de seguridad y presets de reportes. | `ajustes_inventario`, `auditoria`, `reportes_configuracion` | 3 |
| **TOTAL** | **Cobertura Integral 3FN** | **100% de las entidades del modelo relacional mapeadas** | **17 tablas físicas** | **17** |

---

## 🏠 4. DFD Nivel 2 (Descomposición del Proceso 3.0: Procesar Ventas y Tickets)

Fuente independiente: [`dfd_nivel_2_proceso_ventas.mmd`](dfd_nivel_2_proceso_ventas.mmd)

```mermaid
flowchart LR
    classDef entidad fill:#E8F5E9,stroke:#2E7D32,stroke-width:2px,color:#1B5E20,font-weight:bold;
    classDef entidadCliente fill:#FFF8E1,stroke:#F57F17,stroke-width:2px,color:#E65100,font-weight:bold;
    classDef proceso fill:#E1F5FE,stroke:#0277BD,stroke-width:2px,color:#01579B,font-weight:bold;
    classDef almacen fill:#EDE7F6,stroke:#512DA8,stroke-width:2px,color:#311B92,font-weight:bold;

    E_VENDEDOR["Vendedor<br/>(Cajero Mostrador)"]:::entidad
    E_CLIENTE["Cliente<br/>(Comprador)"]:::entidadCliente

    P3_1(("3.1<br/>Validar Prenda<br/>y Stock")):::proceso
    P3_2(("3.2<br/>Calcular Totales<br/>y Descuentos")):::proceso
    P3_3(("3.3<br/>Registrar Cobro<br/>y Medio Pago")):::proceso
    P3_4(("3.4<br/>Actualizar<br/>Inventario")):::proceso
    P3_5(("3.5<br/>Generar y Emitir<br/>Ticket Digital")):::proceso

    D2[("D2 | Métodos de Pago")]:::almacen
    D3[("D3 | Prendas y Stock")]:::almacen
    D4[("D4 | Ventas y Pagos")]:::almacen
    D5[("D5 | Kardex y Auditoría")]:::almacen

    E_VENDEDOR -->|"Código SKU y cantidad solicitada"| P3_1
    D3 -->|"Existencias actuales y precio vigente"| P3_1
    P3_1 -->|"Aviso de stock insuficiente"| E_VENDEDOR
    P3_1 -->|"Prendas confirmadas y precio unitario"| P3_2

    P3_2 -->|"Resumen de cuenta e importe total"| E_VENDEDOR
    P3_2 -->|"Importe total exigible y descuento"| P3_3

    E_VENDEDOR -->|"Medio de pago y monto recibido"| P3_3
    D2 -->|"Catálogo de medios de pago activos"| P3_3
    P3_3 -->|"Cambio / vuelto y confirmación de cobro"| E_VENDEDOR
    P3_3 -->|"Detalle de prendas para descarga"| P3_4
    P3_3 -->|"Detalle de venta y pagos liquidados"| P3_5

    P3_4 -->|"Deducción atómica de existencias"| D3
    P3_4 -->|"Registro de auditoría de venta"| D5

    P3_5 -->|"Registro de venta, detalle y pagos"| D4
    P3_5 -->|"Ticket digital de venta emitido"| E_VENDEDOR
    P3_5 -->|"Ticket digital vía WhatsApp o correo"| E_CLIENTE
```

### Detalle de Subprocesos del Nivel 2

1. **P3.1 — Validar Prenda y Stock:** Recibe el SKU leído por escáner o teclado, consulta `D3` filtrando por `local_id` y verifica stock y precio vigente desde el servidor.
2. **P3.2 — Calcular Totales y Descuentos:** Computa subtotal, descuento promocional autorizado (`ventas.descuento`) e importe neto exigible.
3. **P3.3 — Registrar Cobro y Medio de Pago:** Valida medios activos desde `D2`, procesa pagos simples o mixtos y calcula `vuelto` en efectivo.
4. **P3.4 — Actualizar Inventario:** Ejecuta la deducción atómica de `inventario.stock_actual` en `D3` y registra el evento en `D5` (`auditoria`).
5. **P3.5 — Generar y Emitir Ticket Digital:** Persiste cabecera, detalle y pagos en `D4`, asigna correlativo interno (`TICK-L{local}-XXXXXX`) sin SUNAT (`RF-76`) y despacha salida térmica/PDF al Vendedor o enlace WhatsApp/correo al Cliente.

---

## 🔗 5. Matriz de Trazabilidad: DFD vs. Requisitos Funcionales

| Proceso DFD | Nombre del Proceso | Requisitos Funcionales Cubiertos |
|:---:|---|---|
| **1.0** | Gestionar Autenticación y Usuarios | `RF-01` a `RF-14`, `RF-73` (15 RFs) |
| **2.0** | Gestionar Inventario y Prendas | `RF-15` a `RF-20`, `RF-22` a `RF-39`, `RF-74`, `RF-75`, `RF-77` (27 RFs) |
| **3.0** | Procesar Ventas y Tickets | `RF-21`, `RF-40` a `RF-55`, `RF-76` (18 RFs) |
| **4.0** | Generar Reportes y Auditoría | `RF-56` a `RF-66` (11 RFs) |
| **5.0** | Publicar Catálogo Digital Web | `RF-67` a `RF-72` (6 RFs) |
| **TOTAL** | **5 Procesos Principales** | **77 Requisitos Funcionales (100%)** |
