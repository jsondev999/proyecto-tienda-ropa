# Épica 07: Reportería Estratégica, Analítica y Auditoría Forense

> **Módulo:** M4 — Reportes y Análisis Estratégico (y Auditoría Transversal `RNF-04`)  
> **Requisitos Trazables:** `RF-56` a `RF-66` | `RNF-04`, `RNF-11`, `RNF-12`, `RNF-14`  
> **Casos de Uso:** `CU-13`, `CU-14` | **Diagrama:** `DS-05`  
> **Paquete EDT Relacionado:** `1.3.3.7 Analítica Gerencial, Reportes PDF/Excel y Auditoría`  

---

## Historia de Usuario: HU-17
### Título: Tablero Gerencial, Comparativo Multilocal, Rankings y Exportación PDF/Excel

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-17` |
| **Rol Principal** | Administrador |
| **Prioridad MoSCoW** | **SHOULD HAVE** |
| **Estimación** | 8 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 4 |
| **Requisitos Cubiertos** | `RF-56` a `RF-66` |
| **Dependencias** | `HU-09`, `HU-10`, `HU-12` |

### 1. Narrativa
```text
Como Administrador de Machi's,
Quiero consultar reportes gráficos de ventas por fecha, local, vendedor, categoría y marca, identificar prendas Top y de baja rotación y exportarlos a PDF/Excel,
Para tomar decisiones de abastecimiento y precios respaldadas por cifras netas exactas.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Reportes multicriterio excluyendo ventas anuladas (`RF-56` a `RF-58`, `RF-61`, `RF-62`, `DS-05`)
* **Dado** que el Administrador aplica filtros por rango de fechas, local, vendedor, categoría y marca (con opción de guardar el preset en `reportes_configuracion`),
* **Cuando** consulta `GET /api/v1/reportes/ventas`,
* **Entonces** el servidor filtra estrictamente `ventas.estado = 'COMPLETADA'`, calcula ingresos totales, costos históricos, ganancia bruta y comparativa Local 1 vs. Local 2 (`RF-66`) en `< 5 segundos` (`RNF-11`).

#### Escenario 2: Ranking Top 10 y detección de baja rotación (`RF-59`, `RF-60`)
* **Dado** que el Administrador accede a la pestaña de rotación,
* **Cuando** consulta `GET /api/v1/reportes/ranking`,
* **Entonces** visualiza el Top 10 de prendas más vendidas y el listado de prendas con stock positivo sin ventas en los últimos 30/60 días.

#### Escenario 3: Exportación formal a PDF y Excel (`RF-63`, `RF-64`, `RF-65`)
* **Dado** un reporte filtrado en pantalla con gráficos interactivos (Chart.js / Recharts),
* **Cuando** el Administrador pulsa "Exportar PDF" o "Exportar Excel (.xlsx)",
* **Entonces** el backend genera y descarga el archivo estructurado en `< 5 segundos` mediante DomPDF o PhpSpreadsheet.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Aplicación:** `ConsultarReporteVentasQuery`, `ObtenerRankingPrendasQuery`, `CompararLocalesQuery`, `GuardarConfiguracionReporteCommand`, `ExportarReporteCommand`.
* **Infraestructura:** Consultas SQL agregadas sobre `ventas`, `detalle_ventas`, `pagos_venta`, `productos`, `locales`, `reportes_configuracion`; servicios `DomPDF` y `PhpSpreadsheet`.
* **Presentación:** `GET /api/v1/reportes/ventas`, `GET /api/v1/reportes/ranking`, `ReportesDashboardView.tsx`.

---

## Historia de Usuario: HU-18
### Título: Bitácora Inmutable de Auditoría y Trazabilidad del Sistema

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-18` |
| **Rol Principal** | Administrador |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 5 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 2 |
| **Requisitos Cubiertos** | `RNF-04` (soporte transversal para `RF-05`, `RF-06`, `RF-08`, `RF-10`, `RF-12..14`, `RF-15..17`, `RF-20`, `RF-47`, `RF-53`, `RF-73`) |
| **Dependencias** | `HU-01`, `HU-02` |

### 1. Narrativa
```text
Como Administrador,
Quiero contar con una bitácora de auditoría inmutable que registre automáticamente cada evento sensible del sistema,
Para garantizar trazabilidad forense completa ante discrepancias, bloqueos o anulaciones.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Registro automático de eventos críticos (`RNF-04`)
* **Dado** que se ejecuta una acción crítica (login fallido/bloqueo, alta/edición/desbloqueo/reset de usuario, alta/edición de prenda, ajuste de inventario, venta o anulación),
* **Cuando** se procesa el comando en el backend,
* **Entonces** se inserta automáticamente un registro en `auditoria` guardando `usuario_id`, `accion`, `entidad`, `entidad_id`, `detalle_json`, `ip_origen` y `created_at`.

#### Escenario 2: Inmutabilidad estricta `INSERT ONLY`
* **Dado** que existen registros en `auditoria`,
* **Cuando** cualquier usuario (incluido el Administrador) intenta editar o borrar un registro,
* **Entonces** no existen endpoints `PUT`/`PATCH`/`DELETE` sobre `/api/v1/auditoria` y el usuario de BD carece de privilegios `UPDATE`/`DELETE` sobre dicha tabla.

#### Escenario 3: Visor y filtrado administrativo
* **Dado** que el Administrador accede a `/api/v1/auditoria`,
* **Cuando** filtra por usuario, acción, entidad o rango de fechas,
* **Entonces** visualiza la lista cronológica con vista comparativa de `detalle_json`.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Dominio:** Entidad `RegistroAuditoria`, interfaz `AuditoriaRepositoryInterface` (solo `registrar()` y `consultar()`).
* **Aplicación:** Servicio/Listener de auditoría transversal y `ConsultarAuditoriaQuery`.
* **Infraestructura:** Tabla `auditoria` (`INSERT ONLY`) en MySQL 8.0.
* **Presentación:** `GET /api/v1/auditoria` y visor `AuditoriaView.tsx` exclusivo para `ADMINISTRADOR`.
