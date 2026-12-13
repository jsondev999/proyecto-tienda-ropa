# Propuesta de EDT Optimizada y Diccionario de Trabajo (V2.2)
## Fase de Construcción y Programación del Sistema (Cuenta de Control 1.3.3)

> **Proyecto:** SYSELL Web — Sistema de Gestión Comercial para Tienda de Ropa para Varón (*Machi's*)  
> **Metodología:** Híbrida RUP + Scrum (4 Sprints semanales = 28 días de construcción)  
> **Arquitectura:** Clean Architecture + CQRS (PHP 8.2/Laravel + React 18/TS + MySQL 8.0)  
> **Equipo:** Pollitos Design — ESIS, UNJBG  
> **Fecha:** Octubre 2026  

---

## 1. Estructura Jerárquica de la EDT Optimizada (WBS 1.3.3)

Para subsanar las omisiones de la versión legacy y garantizar trazabilidad 100% hacia los **77 Requisitos Funcionales (`RF-01` a `RF-77`)** y **14 Requisitos No Funcionales (`RNF-01` a `RNF-14`)**, la cuenta de control **`1.3.3 Programar el sistema`** se estructura en **8 paquetes de trabajo**:

```mermaid
graph TD
    A["1.3.3 Programar el Sistema (SYSELL Web v2.0)"] --> B1["1.3.3.1 Seguridad, Auth Sanctum, Usuarios y RBAC"]
    A --> B2["1.3.3.2 Catálogos Maestros Cerrados, Prendas y Variantes SKU"]
    A --> B3["1.3.3.3 Inventario Multilocal, Kardex y Alertas de Reposición"]
    A --> B4["1.3.3.4 Terminal POS, Pagos Mixtos, Tickets Internos y Anulación"]
    A --> B5["1.3.3.5 Resiliencia Offline POS (IndexedDB) y Sincronización"]
    A --> B6["1.3.3.6 Catálogo Digital Web Público y Disponibilidad por Tienda"]
    A --> B7["1.3.3.7 Analítica Gerencial, Reportes PDF/Excel y Auditoría"]
    A --> B8["1.3.3.8 Aseguramiento QA (IEEE 829), Docker y CI/CD"]
```

---

## 2. Diccionario de la EDT (WBS Dictionary)

### Paquete de Trabajo: `1.3.3.1`
**Nombre:** Seguridad, Autenticación Sanctum, Gestión de Usuarios y RBAC  
**Requisitos Trazables:** `RF-01` a `RF-14`, `RF-73` | `RNF-02`, `RNF-03`, `RNF-04`, `RNF-07`  
**Épica / HUs:** `EP-01` (`HU-01`, `HU-02` — 10 SP, Sprint 1) | **Casos de Uso:** `CU-01`, `CU-02`, `CU-03`

* **Objetivo:** Implementar autenticación dual con Laravel Sanctum (cookie SPA + Personal Access Token para POS), bloqueo preventivo al 3er fallo consecutivo, RBAC (`ADMINISTRADOR`/`VENDEDOR`) y administración centralizada de cuentas y contraseñas.
* **Capas Clean Architecture + CQRS:**
  - *Dominio:* Entidad `Usuario`, Value Objects `Username`, `PasswordHash`, interfaz `UsuarioRepositoryInterface`.
  - *Aplicación:* `LoginCommand`, `LogoutCommand`, `CrearUsuarioCommand`, `ActualizarUsuarioCommand`, `DesactivarUsuarioCommand`, `DesbloquearUsuarioCommand`, `ResetPasswordCommand`, `ListarUsuariosQuery`.
  - *Infraestructura:* Hashing `Bcrypt` (coste 12), Laravel Sanctum, persistencia en `usuarios` y `locales`.
  - *Presentación:* Endpoints `/api/v1/auth/*`, `/api/v1/usuarios/*`, middleware `CheckRole`, vistas React Login y Gestión de Usuarios.
* **Roles RACI:** Responsable (R): Aron Cachicatari (Tech Lead / Dev) | UI/UX (C): Luis Condori | QA (C): Giorgini Disalvatore | Aprueba (A): Johan Mamani (PO / Jefe de Proyecto).
* **Criterios de Aceptación (DoD):** Bloqueo exacto al 3er intento fallido (`CP-06`); `HTTP 403` ante bypass RBAC (`CP-08`); cobertura unitaria ≥ 80% en Dominio y Aplicación.

---

### Paquete de Trabajo: `1.3.3.2`
**Nombre:** Catálogos Maestros Cerrados, Prendas Base, Fotos HD y Variantes SKU  
**Requisitos Trazables:** `RF-15` a `RF-17`, `RF-19`, `RF-26` a `RF-34`, `RF-39`, `RF-74` | `RNF-04`, `RNF-12`, `RNF-14`  
**Épica / HUs:** `EP-02` (`HU-03`, `HU-04`, `HU-05` — 14 SP, Sprint 1) | **Casos de Uso:** `CU-05`, `CU-07`

* **Objetivo:** Administrar catálogos cerrados (`categorias`, `marcas`, `tallas`, `colores`), registrar prendas base con galería HD (`imagenes_producto`), generar variantes únicas por SKU (`[CAT]-[MOD]-[COL]-[TAL]`) y asignar stock inicial independiente por local.
* **Capas Clean Architecture + CQRS:**
  - *Dominio:* Agregado `Producto`, entidad `VarianteProducto`, `Categoria`, `Marca`, `Talla`, `Color`, Value Object `Sku`, `ProductoRepositoryInterface`.
  - *Aplicación:* `RegistrarProductoConVariantesCommand`, `ActualizarProductoCommand`, `EliminarProductoCommand`, `GestionarCatalogoMaestroCommand`.
  - *Infraestructura:* Repositorios Eloquent/MySQL con `UNIQUE(producto_id, talla_id, color_id)`, `FULLTEXT(nombre, descripcion)` y almacenamiento de imágenes HD.
  - *Presentación:* Endpoints `/api/v1/catalogos/*`, `/api/v1/productos/*` y matriz interactiva de tallas/colores en React.
* **Roles RACI:** (R) Aron Cachicatari | (C) Luis Condori | (A) Johan Mamani.
* **Criterios de Aceptación (DoD):** Cero campos de texto libre (`CP-74`); bloqueo de eliminación de categorías/prendas con historial (`CP-17`, `CP-28`); creación atómica de variantes y stock inicial (`CP-15`, `CP-19`).

---

### Paquete de Trabajo: `1.3.3.3`
**Nombre:** Inventario Multilocal, Búsqueda Combinada, Kardex y Alertas de Reposición  
**Requisitos Trazables:** `RF-18`, `RF-20`, `RF-22` a `RF-25`, `RF-35` a `RF-38`, `RF-75`, `RF-77` | `RNF-04`, `RNF-08`, `RNF-11`, `RNF-12`, `RNF-13`  
**Épica / HUs:** `EP-03` (`HU-06`, `HU-07`, `HU-08` — 18 SP, Sprint 2) | **Casos de Uso:** `CU-04`, `CU-06`

* **Objetivo:** Proveer consulta de existencias discriminada entre Local 1 y Local 2, búsqueda predictiva `< 1 s`, filtros combinados `AND`, asientos inmutables de Kardex (`ajustes_inventario` con ingresos, mermas, correcciones y transferencias) y alertas automáticas de reposición.
* **Capas Clean Architecture + CQRS:**
  - *Dominio:* Entidad `Inventario` (`stock_actual >= 0`), `AjusteInventario`, `InventarioRepositoryInterface`.
  - *Aplicación:* `RegistrarAjusteStockCommand`, `TransferirStockEntreLocalesCommand`, `BuscarInventarioQuery`, `ObtenerAlertasReposicionQuery`.
  - *Infraestructura:* Transacciones InnoDB con `SELECT ... FOR UPDATE`, registro de `stock_anterior` y `stock_resultante`.
  - *Presentación:* Endpoints `/api/v1/inventario`, `/api/v1/inventario/ajustes` y vista tabular con semáforo visual.
* **Roles RACI:** (R) Aron Cachicatari | (R-QA) Giorgini Disalvatore | (C) Luis Condori | (A) Johan Mamani.
* **Criterios de Aceptación (DoD):** Cero stock negativo bajo concurrencia; búsqueda predictiva `< 1 s` (`CP-35`); alertas y sugerencias de traslado entre locales operativas (`CP-23`, `CP-25`, `CP-77`).

---

### Paquete de Trabajo: `1.3.3.4`
**Nombre:** Terminal POS, Pagos Mixtos, Tickets Digitales Internos y Anulación Supervisada  
**Requisitos Trazables:** `RF-21`, `RF-40` a `RF-53`, `RF-76` | `RNF-04`, `RNF-05`, `RNF-08`, `RNF-11`, `RNF-14`  
**Épica / HUs:** `EP-04` (`HU-09`, `HU-10`, `HU-11`, `HU-12` — 23 SP, Sprint 3) | **Casos de Uso:** `CU-08`, `CU-09`, `CU-11`, `CU-12`

* **Objetivo:** Construir el punto de venta rápido con escaneo de código de barras/SKU, descuentos, liquidación mixta (Efectivo con vuelto, Yape, Plin, Tarjetas), emisión de tickets digitales internos sin SUNAT (térmico 80mm/PDF/WhatsApp) y anulación exclusiva del Administrador con reautenticación y restitución atómica de stock.
* **Capas Clean Architecture + CQRS:**
  - *Dominio:* Agregado `Venta`, `DetalleVenta`, `PagoVenta`, Value Object `Dinero`, `VentaRepositoryInterface`.
  - *Aplicación:* `RegistrarVentaCommand`, `AnularVentaCommand`, `ListarHistorialVentasQuery`, `GenerarTicketPdfQuery`.
  - *Infraestructura:* Transacción ACID en `ventas`, `detalle_ventas`, `pagos_venta`, `inventario`, `ajustes_inventario` y `auditoria`; cálculo de precios siempre desde BD (mitigación OWASP API3).
  - *Presentación:* Endpoints `/api/v1/ventas`, `/api/v1/ventas/{id}/anular`, interfaz POS táctil y plantilla térmica/PDF.
* **Roles RACI:** (R) Aron Cachicatari | (C) Luis Condori | (R-QA) Giorgini Disalvatore | (A) Johan Mamani.
* **Criterios de Aceptación (DoD):** Venta completada `< 2 s` (`RNF-11`); leyenda obligatoria sin valor tributario (`CP-76`); anulación con clave Admin y restitución exacta (`CP-53`).

---

### Paquete de Trabajo: `1.3.3.5`
**Nombre:** Resiliencia Offline POS (IndexedDB / PWA) y Sincronización por Lotes  
**Requisitos Trazables:** `RF-54`, `RF-55` | `RNF-09`, `RNF-10`, `RNF-14`  
**Épica / HUs:** `EP-05` (`HU-13`, `HU-14` — 8 SP, Sprint 4) | **Casos de Uso:** `CU-10`

* **Objetivo:** Garantizar continuidad de ventas en mostrador ante cortes de Internet mediante almacenamiento local en IndexedDB, tickets provisionales y sincronización idempotente automática al recuperar conexión.
* **Capas Clean Architecture + CQRS:**
  - *Aplicación / Infraestructura:* Service Worker PWA, cola local IndexedDB, `SincronizarVentasOfflineCommand`, endpoint `POST /api/v1/ventas/sincronizar-lote` con detección de discrepancias de stock.
  - *Presentación:* Insignia de estado de red (En línea / Offline / Sincronizando) y bandeja de alertas para Administrador.
* **Roles RACI:** (R) Aron Cachicatari | (R-QA) Giorgini Disalvatore | (A) Johan Mamani.
* **Criterios de Aceptación (DoD):** Registro de ventas sin red (`CP-54`); sincronización automática sin duplicados al reconectar (`CP-55`).

---

### Paquete de Trabajo: `1.3.3.6`
**Nombre:** Catálogo Digital Web Público y Disponibilidad Física por Tienda  
**Requisitos Trazables:** `RF-67` a `RF-72` | `RNF-05`, `RNF-06`, `RNF-11`, `RNF-12`, `RNF-13`, `RNF-14`  
**Épica / HUs:** `EP-06` (`HU-15`, `HU-16` — 8 SP, Sprint 4) | **Casos de Uso:** `CU-15`

* **Objetivo:** Publicar la vitrina digital responsiva de *Machi's* sin autenticación, con filtros por categoría/talla/color, galería HD (`imagenes_producto`), stock físico por Local 1 / Local 2, mapa de ubicación y botón para compartir por WhatsApp/OpenGraph.
* **Capas Clean Architecture + CQRS:**
  - *Aplicación:* `ListarCatalogoPublicoQuery`, `ObtenerFichaPrendaPublicaQuery`, `BuscarCatalogoPredictivoQuery` (proyecciones seguras que excluyen `precio_compra`).
  - *Presentación:* Endpoints públicos `/api/v1/catalogo/*` y vitrina Mobile-first (`360 px+`).
* **Roles RACI:** (R) Aron Cachicatari & Luis Condori | (R-QA) Giorgini Disalvatore | (A) Johan Mamani.
* **Criterios de Aceptación (DoD):** Acceso público sin login ni fuga de costos (`CP-67`); LCP `< 2.5 s`; filtros y stock por local exactos (`CP-68` a `CP-72`).

---

### Paquete de Trabajo: `1.3.3.7`
**Nombre:** Analítica Gerencial, Exportación PDF/Excel y Bitácora Inmutable de Auditoría  
**Requisitos Trazables:** `RF-56` a `RF-66` | `RNF-04`, `RNF-11`, `RNF-12`, `RNF-14`  
**Épica / HUs:** `EP-07` (`HU-17`, `HU-18` — 13 SP; `HU-18` en Sprint 2 y `HU-17` en Sprint 4) | **Casos de Uso:** `CU-13`, `CU-14`

* **Objetivo:** Proveer al Administrador tableros gráficos comparativos (Local 1 vs. Local 2), rankings de alta y baja rotación, exclusión estricta de ventas anuladas, exportación PDF/Excel y visor de auditoría forense (`auditoria` `INSERT ONLY`).
* **Capas Clean Architecture + CQRS:**
  - *Aplicación:* `ConsultarReporteVentasQuery`, `ObtenerRankingPrendasQuery`, `CompararLocalesQuery`, `ConsultarAuditoriaQuery`, `ExportarReporteCommand`.
  - *Infraestructura:* Consultas SQL agregadas filtrando `ventas.estado = 'COMPLETADA'`, DomPDF, PhpSpreadsheet y suscriptor de eventos de auditoría.
* **Roles RACI:** (R) Aron Cachicatari | (C) Luis Condori | (R-QA) Giorgini Disalvatore | (A) Johan Mamani.
* **Criterios de Aceptación (DoD):** Reportes generados en `< 5 s` (`RNF-11`); sumatorias exactas excluyendo anuladas (`CP-56` a `CP-66`); bitácora inmutable `INSERT ONLY`.

---

### Paquete de Trabajo: `1.3.3.8`
**Nombre:** Aseguramiento de Calidad (IEEE 829), Contenedorización Docker y CI/CD  
**Requisitos Trazables:** `RNF-01` a `RNF-14`, `CP-01` a `CP-77`, `CP-NF-01` a `CP-NF-14`  
**Épica / Sprint:** Transversal (Sprints 1–4, cierre en Sprint 4)

* **Objetivo:** Ejecutar las pruebas unitarias, de integración, seguridad OWASP y aceptación (UAT), validar scripts DDL/seeds en Docker Compose y operar el pipeline CI de GitHub Actions con calidad estricta.
* **Roles RACI:** QA & UAT (R): Giorgini Disalvatore | DevOps & Docker (R): Aron Cachicatari | Aprobación Final (A): Johan Mamani.
* **Criterios de Aceptación (DoD):** 100% de pruebas críticas en verde; 0 defectos Bloqueantes/Altos abiertos; `schema.sql` y `seeds.sql` ejecutables sin errores en MySQL 8.0; pipeline CI en verde sin `continue-on-error` ni `|| true`.
