# Épica 03: Inventario Multilocal, Kardex, Ajustes y Alertas de Reposición

> **Módulo:** M2 — Gestión de Inventario  
> **Requisitos Trazables:** `RF-18`, `RF-20`, `RF-22` a `RF-25`, `RF-35` a `RF-38`, `RF-75`, `RF-77` | `RNF-04`, `RNF-08`, `RNF-11`, `RNF-12`, `RNF-13`  
> **Casos de Uso:** `CU-04`, `CU-06` | **Diagrama:** `DS-04`  
> **Paquete EDT Relacionado:** `1.3.3.3 Inventario Multilocal, Kardex y Alertas de Reposición`  

---

## Historia de Usuario: HU-06
### Título: Consulta Multilocal de Stock, Búsqueda Predictiva y Filtros Combinables

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-06` |
| **Rol Principal** | Administrador / Vendedor |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 5 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 2 |
| **Requisitos Cubiertos** | `RF-18`, `RF-22`, `RF-35` a `RF-38`, `RF-75` |
| **Dependencias** | `HU-04`, `HU-05` |

### 1. Narrativa
```text
Como Administrador o Vendedor,
Quiero buscar prendas por SKU, código de barras o texto predictivo y aplicar filtros combinados con desglose de stock por Local 1 y Local 2,
Para atender consultas en mostrador en menos de 2 segundos y verificar disponibilidad entre sucursales.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Desglose simultáneo por sucursal (`RF-18`, `RF-22`)
* **Dado** que un usuario consulta una prenda por SKU o nombre,
* **Cuando** abre la vista de inventario,
* **Entonces** el sistema muestra columnas separadas de `stock_actual` para **Local 1** y **Local 2** en tiempo real.

#### Escenario 2: Búsqueda predictiva y filtros combinados AND (`RF-35` a `RF-38`, `RF-75`)
* **Dado** que el usuario ingresa 3+ caracteres y combina categoría + talla + color + marca + local,
* **Cuando** consulta `GET /api/v1/inventario`,
* **Entonces** el backend ejecuta una consulta parametrizada combinada (`AND`) con índice `FULLTEXT` y responde en `< 1 segundo`.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Aplicación:** `BuscarInventarioQuery` / `BuscarInventarioHandler`, `ConsultarStockPorLocalQuery`.
* **Infraestructura:** Consultas paginadas sobre `productos`, `variantes_producto`, `inventario` y `locales` usando `idx_variantes_sku`, `idx_variantes_barras` y `ft_productos_busqueda`.
* **Presentación:** `GET /api/v1/inventario`, tabla interactiva con filtros combinados y badges de stock.

---

## Historia de Usuario: HU-07
### Título: Kardex Inmutable de Ajustes, Ingresos por Compra y Transferencias entre Locales

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-07` |
| **Rol Principal** | Administrador |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 8 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 2 |
| **Requisitos Cubiertos** | `RF-20` |
| **Dependencias** | `HU-06`, `HU-18` |

### 1. Narrativa
```text
Como Administrador,
Quiero registrar ingresos por reposición/compra, salidas por merma, correcciones de conteo físico y transferencias entre locales con justificación obligatoria,
Para mantener un historial de Kardex inmutable y garantizar que el stock nunca sea negativo.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Ajuste manual o recepción por lote con transacción ACID (`RF-20`)
* **Dado** que el Administrador selecciona local, variante, `tipo_ajuste` (`INGRESO`, `SALIDA_MERMA`, `CORRECCION`), cantidad y un motivo de mínimo 10 caracteres,
* **Cuando** envía `POST /api/v1/inventario/ajustes`,
* **Entonces** el sistema bloquea la fila con `SELECT ... FOR UPDATE`, valida `stock_anterior + cantidad >= 0`, actualiza `inventario.stock_actual` e inserta el asiento inmutable en `ajustes_inventario` con `stock_anterior` y `stock_resultante`, más registro en `auditoria`.

#### Escenario 2: Transferencia atómica entre Local 1 y Local 2
* **Dado** que el Administrador transfiere 5 unidades de Local 2 hacia Local 1,
* **Cuando** confirma el traslado,
* **Entonces** dentro de una sola transacción ACID se descuenta el origen (`TRANSFERENCIA_SALIDA`) y se incrementa el destino (`TRANSFERENCIA_ENTRADA`), rechazando con `HTTP 409 Conflict` si el origen no posee stock suficiente.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Dominio:** Entidades `Inventario` (`stockActual >= 0`), `AjusteInventario`, `InventarioRepositoryInterface`.
* **Aplicación:** `RegistrarAjusteStockCommand`, `TransferirStockEntreLocalesCommand`, `ListarKardexQuery`.
* **Infraestructura:** Tablas `inventario` (`CHECK stock_actual >= 0`), `ajustes_inventario` (`INSERT ONLY`) y `auditoria`.
* **Presentación:** `GET / POST /api/v1/inventario/ajustes`, `InventarioAjusteModal.tsx` y visor cronológico de Kardex.

---

## Historia de Usuario: HU-08
### Título: Umbrales de Stock Mínimo, Alertas Críticas y Sugerencias de Reposición Multilocal

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-08` |
| **Rol Principal** | Administrador |
| **Prioridad MoSCoW** | **SHOULD HAVE** |
| **Estimación** | 5 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 2 |
| **Requisitos Cubiertos** | `RF-23`, `RF-24`, `RF-25`, `RF-77` |
| **Dependencias** | `HU-06` |

### 1. Narrativa
```text
Como Administrador,
Quiero configurar umbrales mínimos de stock por variante y local, recibir alertas visuales/críticas y visualizar sugerencias de traslado entre sucursales,
Para evitar quiebres de inventario antes de realizar nuevas compras.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Parametrización de umbral y alertas de bajo stock (`RF-23`, `RF-24`)
* **Dado** que una variante tiene `stock_minimo = 5` en Local 1,
* **Cuando** su `stock_actual` cae a `<= 5`,
* **Entonces** la interfaz marca la fila con distintivo visual naranja ("Stock Bajo") y rojo cuando llega a `0` ("Agotado").

#### Escenario 2: Notificación de quiebre y sugerencia de traslado interno (`RF-25`, `RF-77`)
* **Dado** que una variante tiene `stock_actual <= stock_minimo` (o `0`) en Local 1, pero excedente en Local 2,
* **Cuando** el Administrador abre su Dashboard de alertas,
* **Entonces** el sistema destaca el quiebre crítico y sugiere un traslado desde Local 2 hacia Local 1.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Aplicación:** `ActualizarStockMinimoCommand`, `ObtenerAlertasReposicionQuery`.
* **Infraestructura:** Consulta comparativa sobre `inventario` cruzando `local_id = 1` vs `local_id = 2`.
* **Presentación:** Tarjeta de alertas críticas y filtro rápido "Artículos por reponer" en Dashboard Admin.
