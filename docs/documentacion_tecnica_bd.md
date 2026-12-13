# Documentación Técnica de Base de Datos (MySQL 8.0)

**Proyecto:** Sistema de Gestión Comercial — Tienda de Ropa para Varón (*Machi's*, SYSELL Web v2.0)  
**Versión:** 2.2 (Sincronizada 1:1 con [`database/schema.sql`](../database/schema.sql) y [`diagrama_entidad_relacion.mmd`](diagrama_entidad_relacion.mmd))  
**Motor de Base de Datos:** MySQL 8.0 (InnoDB, `utf8mb4_unicode_ci`)  
**Total de Entidades:** 17 Tablas Normalizadas en Tercera Forma Normal (3FN)  
**Fecha:** Octubre 2026  

---

## 1. Planteamiento de Entidades

### 🏢 Entidades Principales (8)
1. **`locales`**: Las dos tiendas físicas de *Machi's* (extensible a N locales, `RNF-12`) con dirección, teléfono y coordenadas para el mapa público.
2. **`usuarios`**: Cuentas de acceso (`ADMINISTRADOR`, `VENDEDOR`), `documento_identidad` único (`RF-10`), `username`, hash Bcrypt, contador de intentos y bloqueo (`RF-06`).
3. **`productos`**: Definición base de cada prenda con `precio_compra` (uso interno) y `precio_venta` (público), e índice `FULLTEXT (nombre, descripcion)` para búsqueda predictiva (`RF-35`, `DS-07`). Las imágenes residen únicamente en `imagenes_producto` (estricto 3FN).
4. **`variantes_producto`**: Combinación vendible única `(producto_id, talla_id, color_id)` con `sku` (`[CAT]-[MOD]-[COL]-[TAL]`) y `codigo_barras`.
5. **`inventario`**: Stock físico por sucursal `(local_id, variante_id)` con `CHECK (stock_actual >= 0)` y `stock_minimo`.
6. **`ventas`**: Encabezado de venta POS con `numero_ticket` (`TICK-L{local}-XXXXXX`), `subtotal`, `descuento`, `total`, `estado` (`COMPLETADA`/`ANULADA`), trazabilidad de anulación (`motivo_anulacion`, `anulado_por`, `anulado_en`) y `sincronizado_nube` (`RF-44..55`, `RF-76`).
7. **`detalle_ventas`**: Líneas vendidas con precios y costos históricos congelados al momento de la venta.
8. **`pagos_venta`**: Desglose de pagos simples o mixtos (`RF-45`) con `monto_recibido` y `vuelto` (`RF-46`).

### 🏷️ Catálogos Maestros y Entidades de Control (9)
9. **`categorias`**, 10. **`marcas`**, 11. **`tallas`**, 12. **`colores`** (con `codigo_hex`) y 13. **`metodos_pago`**: Catálogos cerrados administrados por el Administrador (`RF-74`).
14. **`imagenes_producto`**: Galería HD de cada prenda (`orden = 0` marca la imagen principal, `RF-69`).
15. **`ajustes_inventario`**: Kardex inmutable con `tipo_ajuste` (`INGRESO`, `SALIDA_MERMA`, `CORRECCION`, `TRANSFERENCIA_SALIDA`, `TRANSFERENCIA_ENTRADA`, `ANULACION_VENTA`), `stock_anterior` y `stock_resultante` (`RF-20`, `CU-06`, `CU-12`).
16. **`reportes_configuracion`**: Presets de filtros JSON guardados por el Administrador (`RF-62`).
17. **`auditoria`**: Bitácora `INSERT ONLY` de operaciones críticas con `detalle_json` e `ip_origen` (`RNF-04`, `HU-18`).

---

## 2. Diccionario de Datos (Detalle de las 17 Tablas)

### 2.1 Tabla: `locales`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador del local comercial. |
| `nombre` | `VARCHAR(100)` | UK | NOT NULL | Nombre de la sucursal. |
| `direccion` | `VARCHAR(255)` | - | NOT NULL | Dirección física del local. |
| `telefono` | `VARCHAR(20)` | - | NULL | Teléfono de contacto. |
| `latitud` / `longitud` | `DECIMAL(10,8)` / `DECIMAL(11,8)` | - | NULL | Coordenadas para mapa del catálogo web. |
| `activo` | `TINYINT(1)` | IDX | NOT NULL | `1` Activo, `0` Inactivo. Default `1`. |
| `created_at`, `updated_at` | `TIMESTAMP` | - | NOT NULL | Marcas de tiempo de auditoría. |

### 2.2 Tabla: `usuarios`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador del usuario. |
| `local_id` | `BIGINT UNSIGNED` | FK | NULL | Local asignado (`NULL` para Admin global). |
| `nombre_completo` | `VARCHAR(150)` | - | NOT NULL | Nombres y apellidos completos. |
| `documento_identidad` | `VARCHAR(20)` | UK | NOT NULL | DNI/CE único del colaborador (`RF-10`). |
| `username` | `VARCHAR(50)` | UK, IDX | NOT NULL | Usuario único para inicio de sesión (`RF-01`). |
| `password_hash` | `VARCHAR(255)` | - | NOT NULL | Hash Bcrypt (coste 12) con salt individual (`RNF-03`). |
| `rol` | `ENUM('ADMINISTRADOR','VENDEDOR')` | IDX | NOT NULL | Rol RBAC oficial (`RF-07`, `RNF-02`). |
| `intentos_fallidos` | `TINYINT UNSIGNED` | - | NOT NULL | Contador de fallos consecutivos (bloqueo en 3, `RF-06`). |
| `bloqueado` | `TINYINT(1)` | - | NOT NULL | `1` Bloqueado preventivamente, `0` Normal. |
| `activo` | `TINYINT(1)` | IDX | NOT NULL | Borrado lógico (`0` = desactivado, `RF-13`). |
| `ultimo_acceso` | `TIMESTAMP` | - | NULL | Fecha/hora del último login exitoso. |
| `created_at`, `updated_at` | `TIMESTAMP` | - | NOT NULL | Auditoría temporal. |

### 2.3–2.7 Tablas de Catálogos Maestros (`categorias`, `marcas`, `tallas`, `colores`, `metodos_pago`)
| Tabla | Columnas Específicas | Restricciones |
|---|---|---|
| `categorias` | `id`, `nombre` (`VARCHAR(80)` UK), `descripcion` (`VARCHAR(255)` NULL), `activo`, `created_at`, `updated_at` | `ON DELETE RESTRICT` desde `productos` (`RF-28`). |
| `marcas` | `id`, `nombre` (`VARCHAR(80)` UK), `activo`, `created_at`, `updated_at` | `ON DELETE RESTRICT` desde `productos`. |
| `tallas` | `id`, `nombre` (`VARCHAR(20)` UK), `activo`, `created_at`, `updated_at` | `ON DELETE RESTRICT` desde `variantes_producto`. |
| `colores` | `id`, `nombre` (`VARCHAR(50)` UK), `codigo_hex` (`VARCHAR(7)` NULL), `activo`, `created_at`, `updated_at` | `ON DELETE RESTRICT` desde `variantes_producto`. |
| `metodos_pago` | `id`, `nombre` (`VARCHAR(50)` UK), `activo`, `created_at`, `updated_at` | `ON DELETE RESTRICT` desde `pagos_venta`. |

### 2.8 Tabla: `productos`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador de prenda base. |
| `categoria_id` | `BIGINT UNSIGNED` | FK | NOT NULL | Categoría maestra (`RF-74`). |
| `marca_id` | `BIGINT UNSIGNED` | FK | NOT NULL | Marca maestra (`RF-74`). |
| `codigo_modelo` | `VARCHAR(50)` | UK, IDX | NOT NULL | Código de modelo base. |
| `nombre` | `VARCHAR(150)` | IDX, FT | NOT NULL | Nombre comercial (indexado `FULLTEXT`). |
| `descripcion` | `TEXT` | FT | NULL | Ficha descriptiva (indexada `FULLTEXT`). |
| `precio_compra` | `DECIMAL(10, 2)` | CHECK | NOT NULL | Costo referencial interno (`> 0`; oculto en catálogo público). |
| `precio_venta` | `DECIMAL(10, 2)` | CHECK | NOT NULL | Precio de venta al público en PEN (`> precio_compra`, `CU-05`). |
| `activo` | `TINYINT(1)` | IDX | NOT NULL | `1` Activo, `0` Desactivado (`RF-17`). |
| `created_at`, `updated_at` | `TIMESTAMP` | - | NOT NULL | Auditoría temporal. |

### 2.9 Tabla: `imagenes_producto`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador de imagen HD. |
| `producto_id` | `BIGINT UNSIGNED` | FK, IDX | NOT NULL | Producto propietario (`ON DELETE CASCADE`). |
| `url` | `VARCHAR(512)` | - | NOT NULL | URL pública en almacenamiento de objetos. |
| `orden` | `TINYINT UNSIGNED` | IDX | NOT NULL | Posición en galería (`0` = imagen principal). |
| `activo` | `TINYINT(1)` | - | NOT NULL | Estado de visibilidad. Default `1`. |
| `created_at` | `TIMESTAMP` | - | NOT NULL | Fecha de carga. |

### 2.10 Tabla: `variantes_producto`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador de variante vendible. |
| `producto_id`, `talla_id`, `color_id` | `BIGINT UNSIGNED` | FK, UK | NOT NULL | Restricción compuesta `uk_producto_talla_color`. |
| `sku` | `VARCHAR(60)` | UK, IDX | NOT NULL | SKU único `[CAT]-[MOD]-[COL]-[TAL]`. |
| `codigo_barras` | `VARCHAR(60)` | UK, IDX | NULL | Código para escáner óptico en POS. |
| `activo` | `TINYINT(1)` | - | NOT NULL | Estado operativo. |
| `created_at`, `updated_at` | `TIMESTAMP` | - | NOT NULL | Auditoría temporal. |

### 2.11 Tabla: `inventario`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador del registro de stock. |
| `local_id`, `variante_id` | `BIGINT UNSIGNED` | FK, UK | NOT NULL | Restricción compuesta `uk_local_variante`. |
| `stock_actual` | `INT` | IDX, CHECK | NOT NULL | Existencias físicas (`>= 0`). Default `0`. |
| `stock_minimo` | `INT` | IDX, CHECK | NOT NULL | Umbral de alerta (`>= 0`, `RF-24`). Default `5`. |
| `updated_at` | `TIMESTAMP` | - | NOT NULL | Última actualización de stock. |

### 2.12 Tabla: `ventas`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador de venta. |
| `numero_ticket` | `VARCHAR(30)` | UK, IDX | NOT NULL | Correlativo interno (`TICK-L1-000145`, sin SUNAT). |
| `client_uuid` | `CHAR(36)` | UK | NULL | UUID v4 generado en IndexedDB para sincronización offline idempotente (`RF-55`, `RNF-10`, `CP-NF-10`). |
| `local_id`, `usuario_id` | `BIGINT UNSIGNED` | FK | NOT NULL | Local y usuario emisor. |
| `subtotal`, `descuento`, `total` | `DECIMAL(10, 2)` | CHECK | NOT NULL | Importes monetarios (`descuento <= subtotal`, `total = subtotal - descuento`). |
| `estado` | `ENUM('COMPLETADA','ANULADA')` | IDX | NOT NULL | Estado contable (`RF-51`, `RF-53`). Default `'COMPLETADA'`. |
| `motivo_anulacion` | `VARCHAR(255)` | - | NULL | Justificación obligatoria cuando `estado = 'ANULADA'`. |
| `anulado_por` | `BIGINT UNSIGNED` | FK | NULL | ID del Administrador que autorizó la anulación (`RF-53`). |
| `anulado_en` | `TIMESTAMP` | - | NULL | Fecha/hora exacta de anulación. |
| `fecha_venta` | `TIMESTAMP` | IDX | NOT NULL | Fecha/hora de confirmación de venta. |
| `sincronizado_nube` | `TINYINT(1)` | - | NOT NULL | `1` Sincronizado, `0` Pendiente offline (`RF-55`). |
| `created_at` | `TIMESTAMP` | - | NOT NULL | Timestamp de inserción. |

### 2.13 Tabla: `detalle_ventas`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador de línea de venta. |
| `venta_id`, `variante_id` | `BIGINT UNSIGNED` | FK | NOT NULL | Venta y variante vendida. |
| `cantidad` | `INT UNSIGNED` | CHECK | NOT NULL | Unidades vendidas (`> 0`). |
| `precio_unitario`, `costo_unitario`, `subtotal` | `DECIMAL(10, 2)` | - | NOT NULL | Precios históricos congelados para cálculo exacto de margen. |

### 2.14 Tabla: `pagos_venta`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador del pago. |
| `venta_id`, `metodo_pago_id` | `BIGINT UNSIGNED` | FK | NOT NULL | Venta y medio de pago (`RF-45`). |
| `monto` | `DECIMAL(10, 2)` | CHECK | NOT NULL | Importe neto aplicado (`> 0`). |
| `monto_recibido` | `DECIMAL(10, 2)` | CHECK | NULL | Efectivo entregado por el cliente (`IS NULL OR >= monto`, `RF-46`). |
| `vuelto` | `DECIMAL(10, 2)` | CHECK | NOT NULL | Cambio devuelto (`>= 0`, `RF-46`). Default `0.00`. |
| `referencia` | `VARCHAR(100)` | - | NULL | Código de operación Yape/Plin o últimos 4 dígitos POS (registro declarativo interno; sin pasarela de pago). |

> **Nota de Alcance de Negocio:** Las tablas `metodos_pago` y `pagos_venta` realizan un **registro declarativo interno** para control de ingresos y movimientos del dueño; **no existe integración con pasarelas de pago online** ni procesamiento bancario externo.

### 2.15 Tabla: `ajustes_inventario`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador de asiento de Kardex. |
| `local_id`, `variante_id`, `usuario_id` | `BIGINT UNSIGNED` | FK | NOT NULL | Local, variante y usuario responsable. |
| `tipo_ajuste` | `ENUM(...)` | IDX | NOT NULL | `INGRESO`, `SALIDA_MERMA`, `CORRECCION`, `TRANSFERENCIA_SALIDA`, `TRANSFERENCIA_ENTRADA`, `ANULACION_VENTA`. |
| `cantidad` | `INT` | - | NOT NULL | Variación neta (+ o -). |
| `stock_anterior`, `stock_resultante` | `INT` | - | NOT NULL | Saldos de auditoría previo y posterior al movimiento. |
| `motivo` | `VARCHAR(255)` | - | NOT NULL | Justificación obligatoria (mín. 10 caracteres). |
| `fecha_ajuste` | `TIMESTAMP` | IDX | NOT NULL | Timestamp del asiento. |

### 2.16 Tabla: `reportes_configuracion`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador del preset guardado. |
| `usuario_id` | `BIGINT UNSIGNED` | FK | NOT NULL | Administrador propietario. |
| `nombre_reporte` | `VARCHAR(100)` | - | NOT NULL | Nombre descriptivo del preset. |
| `filtros_json` | `JSON` | - | NOT NULL | Filtros combinados guardados (`RF-62`). |
| `created_at`, `updated_at` | `TIMESTAMP` | - | NOT NULL | Auditoría temporal. |

### 2.17 Tabla: `auditoria`
| Atributo | Tipo | Clave | Nulabilidad | Descripción |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | PK | NOT NULL | Identificador del evento (`INSERT ONLY`). |
| `usuario_id` | `BIGINT UNSIGNED` | FK | NOT NULL | Actor que ejecutó la acción. |
| `accion` | `VARCHAR(60)` | IDX | NOT NULL | Código de acción (`LOGIN_FAILED`, `ANULAR_VENTA`, `RESET_PASSWORD`, etc.). |
| `entidad` | `VARCHAR(60)` | IDX | NOT NULL | Tabla afectada (`usuarios`, `ventas`, `productos`, etc.). |
| `entidad_id` | `BIGINT UNSIGNED` | - | NULL | ID del registro afectado. |
| `detalle_json` | `JSON` | - | NULL | Snapshot con valores anteriores/nuevos. |
| `ip_origen` | `VARCHAR(45)` | - | NULL | Dirección IPv4/IPv6 de origen. |
| `created_at` | `TIMESTAMP` | IDX | NOT NULL | Marca temporal inmutable. |

---

## 3. Definición Completa de Relaciones (21 Claves Foráneas)

| # | Tabla Origen | Cardinalidad | Tabla Destino | Llave Foránea | Política `ON DELETE` |
|:---:|---|:---:|---|---|---|
| 1 | `locales` | 1 : N | `usuarios` | `usuarios.local_id` | `SET NULL` |
| 2 | `categorias` | 1 : N | `productos` | `productos.categoria_id` | `RESTRICT` |
| 3 | `marcas` | 1 : N | `productos` | `productos.marca_id` | `RESTRICT` |
| 4 | `productos` | 1 : N | `imagenes_producto` | `imagenes_producto.producto_id` | `CASCADE` |
| 5 | `productos` | 1 : N | `variantes_producto` | `variantes_producto.producto_id` | `CASCADE` |
| 6 | `tallas` | 1 : N | `variantes_producto` | `variantes_producto.talla_id` | `RESTRICT` |
| 7 | `colores` | 1 : N | `variantes_producto` | `variantes_producto.color_id` | `RESTRICT` |
| 8 | `locales` | 1 : N | `inventario` | `inventario.local_id` | `CASCADE` |
| 9 | `variantes_producto` | 1 : N | `inventario` | `inventario.variante_id` | `CASCADE` |
| 10 | `locales` | 1 : N | `ventas` | `ventas.local_id` | `RESTRICT` |
| 11 | `usuarios` | 1 : N | `ventas` | `ventas.usuario_id` | `RESTRICT` |
| 12 | `usuarios` | 1 : N | `ventas` | `ventas.anulado_por` | `RESTRICT` |
| 13 | `ventas` | 1 : N | `detalle_ventas` | `detalle_ventas.venta_id` | `CASCADE` |
| 14 | `variantes_producto` | 1 : N | `detalle_ventas` | `detalle_ventas.variante_id` | `RESTRICT` |
| 15 | `ventas` | 1 : N | `pagos_venta` | `pagos_venta.venta_id` | `CASCADE` |
| 16 | `metodos_pago` | 1 : N | `pagos_venta` | `pagos_venta.metodo_pago_id` | `RESTRICT` |
| 17 | `locales` | 1 : N | `ajustes_inventario` | `ajustes_inventario.local_id` | `RESTRICT` |
| 18 | `variantes_producto` | 1 : N | `ajustes_inventario` | `ajustes_inventario.variante_id` | `RESTRICT` |
| 19 | `usuarios` | 1 : N | `ajustes_inventario` | `ajustes_inventario.usuario_id` | `RESTRICT` |
| 20 | `usuarios` | 1 : N | `reportes_configuracion` | `reportes_configuracion.usuario_id` | `CASCADE` |
| 21 | `usuarios` | 1 : N | `auditoria` | `auditoria.usuario_id` | `RESTRICT` |

---

## 4. Diagrama Entidad-Relación Completo (17 Tablas en Mermaid)

Fuente canónica sincronizada: [`diagrama_entidad_relacion.mmd`](diagrama_entidad_relacion.mmd)

```mermaid
erDiagram
    locales ||--o{ usuarios : "asigna a"
    categorias ||--o{ productos : "clasifica"
    marcas ||--o{ productos : "identifica"
    productos ||--o{ imagenes_producto : "tiene galeria de"
    productos ||--|{ variantes_producto : "desglosa en"
    tallas ||--o{ variantes_producto : "define talla de"
    colores ||--o{ variantes_producto : "define color de"
    locales ||--|{ inventario : "almacena stock en"
    variantes_producto ||--|{ inventario : "dispone stock en"
    locales ||--o{ ventas : "registra en"
    usuarios ||--o{ ventas : "atiende y emite"
    usuarios ||--o{ ventas : "anula"
    ventas ||--|{ detalle_ventas : "contiene items de"
    variantes_producto ||--o{ detalle_ventas : "se comercializa en"
    ventas ||--|{ pagos_venta : "se liquida con"
    metodos_pago ||--o{ pagos_venta : "utilizado en"
    locales ||--o{ ajustes_inventario : "ocurre en"
    variantes_producto ||--o{ ajustes_inventario : "modifica cantidad de"
    usuarios ||--o{ ajustes_inventario : "autorizado por"
    usuarios ||--o{ reportes_configuracion : "configura y guarda"
    usuarios ||--o{ auditoria : "genera evento en"

    locales {
        BIGINT_UNSIGNED id PK
        VARCHAR_100 nombre UK
        VARCHAR_255 direccion
        VARCHAR_20 telefono
        DECIMAL_10_8 latitud
        DECIMAL_11_8 longitud
        TINYINT_1 activo
    }
    usuarios {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED local_id FK
        VARCHAR_150 nombre_completo
        VARCHAR_20 documento_identidad UK
        VARCHAR_50 username UK
        VARCHAR_255 password_hash
        ENUM_ROL rol
        TINYINT_UNSIGNED intentos_fallidos
        TINYINT_1 bloqueado
        TINYINT_1 activo
    }
    categorias {
        BIGINT_UNSIGNED id PK
        VARCHAR_80 nombre UK
        VARCHAR_255 descripcion
        TINYINT_1 activo
    }
    marcas {
        BIGINT_UNSIGNED id PK
        VARCHAR_80 nombre UK
        TINYINT_1 activo
    }
    tallas {
        BIGINT_UNSIGNED id PK
        VARCHAR_20 nombre UK
        TINYINT_1 activo
    }
    colores {
        BIGINT_UNSIGNED id PK
        VARCHAR_50 nombre UK
        VARCHAR_7 codigo_hex
        TINYINT_1 activo
    }
    metodos_pago {
        BIGINT_UNSIGNED id PK
        VARCHAR_50 nombre UK
        TINYINT_1 activo
    }
    productos {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED categoria_id FK
        BIGINT_UNSIGNED marca_id FK
        VARCHAR_50 codigo_modelo UK
        VARCHAR_150 nombre
        TEXT descripcion
        DECIMAL_10_2 precio_compra
        DECIMAL_10_2 precio_venta
        TINYINT_1 activo
    }
    imagenes_producto {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED producto_id FK
        VARCHAR_512 url
        TINYINT_UNSIGNED orden
        TINYINT_1 activo
    }
    variantes_producto {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED producto_id FK
        BIGINT_UNSIGNED talla_id FK
        BIGINT_UNSIGNED color_id FK
        VARCHAR_60 sku UK
        VARCHAR_60 codigo_barras UK
        TINYINT_1 activo
    }
    inventario {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED local_id FK
        BIGINT_UNSIGNED variante_id FK
        INT stock_actual
        INT stock_minimo
    }
    ventas {
        BIGINT_UNSIGNED id PK
        VARCHAR_30 numero_ticket UK
        CHAR_36 client_uuid UK
        BIGINT_UNSIGNED local_id FK
        BIGINT_UNSIGNED usuario_id FK
        DECIMAL_10_2 subtotal
        DECIMAL_10_2 descuento
        DECIMAL_10_2 total
        ENUM_ESTADO estado
        VARCHAR_255 motivo_anulacion
        BIGINT_UNSIGNED anulado_por FK
        TIMESTAMP anulado_en
        TINYINT_1 sincronizado_nube
    }
    detalle_ventas {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED venta_id FK
        BIGINT_UNSIGNED variante_id FK
        INT_UNSIGNED cantidad
        DECIMAL_10_2 precio_unitario
        DECIMAL_10_2 costo_unitario
        DECIMAL_10_2 subtotal
    }
    pagos_venta {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED venta_id FK
        BIGINT_UNSIGNED metodo_pago_id FK
        DECIMAL_10_2 monto
        DECIMAL_10_2 monto_recibido
        DECIMAL_10_2 vuelto
        VARCHAR_100 referencia
    }
    ajustes_inventario {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED local_id FK
        BIGINT_UNSIGNED variante_id FK
        BIGINT_UNSIGNED usuario_id FK
        ENUM_TIPO tipo_ajuste
        INT cantidad
        INT stock_anterior
        INT stock_resultante
        VARCHAR_255 motivo
    }
    reportes_configuracion {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED usuario_id FK
        VARCHAR_100 nombre_reporte
        JSON filtros_json
    }
    auditoria {
        BIGINT_UNSIGNED id PK
        BIGINT_UNSIGNED usuario_id FK
        VARCHAR_60 accion
        VARCHAR_60 entidad
        BIGINT_UNSIGNED entidad_id
        JSON detalle_json
        VARCHAR_45 ip_origen
    }
```

---

## 5. Frontera entre Tablas de Dominio (`schema.sql`) y Tablas de Infraestructura Laravel / Sanctum

- **Tablas de Dominio del Negocio (17 tablas):** Definidas explícitamente en [`database/schema.sql`](../database/schema.sql), normalizadas en 3FN y versionadas como Única Fuente de Verdad (SSOT) funcional para inventario, movimientos Kardex, ventas internas y catálogo público.
- **Tablas de Infraestructura del Framework (Laravel 11 + Sanctum):** Durante el scaffolding de **Sprint 0 / Sprint 1**, Laravel incorpora sus propias tablas operativas mediante `php artisan migrate`:
  - `personal_access_tokens`: Gestión de tokens Bearer para terminales POS y sincronización offline (`CU-01`, `CU-10`).
  - `sessions`, `migrations`, `cache`, `jobs`: Soporte de sesiones web SPA (`HttpOnly` + CSRF), control de migraciones y colas internas.
- **Estrategia anti-colisión:** En la fase de Diseño/QA actual, `docker-compose.yml` monta `schema.sql` y `seeds.sql` en `/docker-entrypoint-initdb.d/` para levantar el entorno DDL puro; al inicializar `backend/` con Laravel, las migraciones oficiales sustituyen dicho bootstrap automático para coexistir sin duplicidades entre el esquema de dominio y las tablas de Sanctum.
