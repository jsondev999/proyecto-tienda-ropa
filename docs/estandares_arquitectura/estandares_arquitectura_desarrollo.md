# Estándares de Arquitectura y Desarrollo — SYSELL Web

> **Código de documento:** STD-ARQ-SYSELL-WEB-2026  
> **Versión:** 2.2 — Alineada a 5 Módulos, 77 RFs (`RF-01..77`), 14 RNFs (`RNF-01..14`) y 17 Tablas MySQL 8.0  
> **Proyecto:** SYSELL Web — Sistema de Gestión Comercial para Tienda de Ropa para Varón (*Machi's*)  
> **Equipo:** Pollitos Design — ESIS, UNJBG  
> **Fecha de emisión:** Octubre 2026  
> **Asignatura:** Ingeniería de Software I — Ciclo VI  

---

## Historial de revisiones

| N° | Fecha | Motivo del cambio | Elaborado por | Estado |
|----|-------|-------------------|---------------|--------|
| 1.0 | 22/09/2026 | Versión inicial del estándar de arquitectura y desarrollo. | Equipo Pollitos Design | Superado |
| 2.0 | 28/09/2026 | Adecuación a sistema web: React + TypeScript, API REST Laravel, seguridad web y diseño responsive. | Equipo Pollitos Design | Superado |
| 2.2 | 19/10/2026 | Reconciliación integral con 5 módulos (incl. Catálogo Público y Modo Offline), 77 RFs, 14 RNFs, 17 tablas en plural (`schema.sql`), rutas `/api/v1/` y Laravel Sanctum dual. | Equipo Pollitos Design | **Aprobado** |

---

## 1. Objeto y Finalidad

Establecer el estándar técnico obligatorio de arquitectura, codificación, base de datos, API REST, seguridad y pruebas para **SYSELL Web v2.0**, garantizando uniformidad, mantenibilidad, trazabilidad y cumplimiento de **ISO/IEC 25010** y **OWASP Top 10**.

---

## 2. Ámbito de Aplicación

De aplicación obligatoria para todos los componentes del sistema:
1. **Cliente Web Administrativo / POS (PWA Responsive):** React 18 + TypeScript + Vite + Tailwind CSS (soporte offline con IndexedDB y Service Workers).
2. **Catálogo Digital Web Público (Solo lectura sin login):** Integrado en la misma SPA bajo rutas públicas responsivas.
3. **API REST Backend:** PHP 8.2+ con Laravel (Clean Architecture + CQRS) bajo prefijo obligatorio `/api/v1/`.
4. **Base de Datos Relacional:** MySQL 8.0 (InnoDB, `utf8mb4_unicode_ci`, 17 tablas en 3FN).

---

## 3. Arquitectura General del Sistema

### 3.1. Stack Tecnológico Oficial

| Componente | Responsabilidad | Tecnología Oficial |
|---|---|---|
| **Cliente Web (Admin, POS, Catálogo Público)** | Interfaz responsive Mobile-first (360 px+) con soporte PWA offline para terminal POS. | React 18 + TypeScript + Vite + Tailwind CSS |
| **API REST (Backend)** | Reglas de dominio, Commands y Queries (CQRS), RBAC, transacciones ACID y exportadores. | PHP 8.2+ con Laravel + Laravel Sanctum |
| **Base de Datos** | Persistencia relacional centralizada de los 2 locales de *Machi's* (extensible a N locales). | MySQL 8.0 (InnoDB) |
| **Servicios de Soporte** | Almacenamiento de fotos HD, backups diarios en nube y exportación PDF/Excel. | Cloud Storage (S3/Cloudinary), DomPDF, PhpSpreadsheet |
| **Infraestructura Local / CI** | Entorno reproducible y validación automatizada. | Docker Compose + GitHub Actions |

### 3.2. Módulos Oficiales del Sistema (v2.0)

| Módulo | Requisitos Funcionales | Casos de Uso | Actores |
|---|---|---|---|
| **M1: Autenticación y Seguridad** | `RF-01` a `RF-14`, `RF-73` (15 RFs) | `CU-01` a `CU-03` | Administrador, Vendedor |
| **M2: Gestión de Inventario y Catálogos** | `RF-15` a `RF-39`, `RF-74`, `RF-75`, `RF-77` (28 RFs) | `CU-04` a `CU-07` | Administrador, Vendedor (solo consulta) |
| **M3: Registro y Gestión de Ventas (POS)** | `RF-40` a `RF-55`, `RF-76` (17 RFs) | `CU-08` a `CU-12` | Vendedor, Administrador (anulación exclusiva) |
| **M4: Reportes y Análisis Estratégico** | `RF-56` a `RF-66` (11 RFs) | `CU-13`, `CU-14` | Administrador |
| **M5: Catálogo Digital Web Público** | `RF-67` a `RF-72` (6 RFs) | `CU-15` | Cliente (Visitante Web sin login) |

---

## 4. Clean Architecture y Patrón CQRS

### 4.1. Cuatro Capas Concéntricas (Regla de Dependencia hacia el Dominio)

| Capa | Contenido | Puede depender de | Ejemplos en SYSELL |
|---|---|---|---|
| **Dominio** | Entidades puras, Value Objects (`Sku`, `Dinero`), reglas invariantes e interfaces de repositorio (`*RepositoryInterface`). | **Nada** (cero dependencias de Laravel/SQL) | `Usuario`, `Producto`, `VarianteProducto`, `Venta`, `ProductoRepositoryInterface` |
| **Aplicación** | Commands (escritura), Queries (lectura), Handlers (1:1) y DTOs inmutables. | Dominio | `RegistrarVentaCommand`, `RegistrarVentaHandler`, `ConsultarCatalogoPublicoQuery` |
| **Infraestructura** | Repositorios Eloquent/MySQL, hashing Bcrypt, Sanctum, almacenamiento de fotos y exportadores PDF/Excel. | Aplicación, Dominio | `EloquentVentaRepository`, `TicketPdfExporter`, `S3ImageStorage` |
| **Presentación** | Controladores REST delgados, FormRequests, Middlewares RBAC y vistas React/TS. | Aplicación | `VentaController`, `CatalogoController`, `TerminalPosView.tsx` |

### 4.2. Catálogo Principal de Commands y Queries (CQRS)

| Módulo | Commands (Escritura / Mutación) | Queries (Lectura Optimizada) |
|---|---|---|
| **M1: Seguridad** | `LoginCommand`, `LogoutCommand`, `CrearUsuarioCommand`, `ActualizarUsuarioCommand`, `DesactivarUsuarioCommand`, `DesbloquearUsuarioCommand`, `ResetPasswordCommand` | `ListarUsuariosQuery`, `ObtenerPerfilUsuarioQuery` |
| **M2: Inventario** | `GestionarCatalogoMaestroCommand`, `RegistrarProductoConVariantesCommand`, `ActualizarProductoCommand`, `EliminarProductoCommand`, `RegistrarAjusteStockCommand`, `TransferirStockEntreLocalesCommand` | `BuscarInventarioQuery`, `ConsultarStockPorLocalQuery`, `ObtenerAlertasReposicionQuery` |
| **M3: Ventas POS** | `RegistrarVentaCommand`, `AnularVentaCommand`, `SincronizarVentasOfflineCommand` | `ListarHistorialVentasQuery`, `ObtenerDetalleVentaQuery`, `GenerarTicketPdfQuery` |
| **M4: Reportes y Auditoría** | `GuardarConfiguracionReporteCommand`, `ExportarReporteCommand` | `ConsultarReporteVentasQuery`, `ObtenerRankingPrendasQuery`, `CompararLocalesQuery`, `ConsultarAuditoriaQuery` |
| **M5: Catálogo Público** | *(Solo lectura)* | `ListarCatalogoPublicoQuery`, `ObtenerFichaPrendaPublicaQuery`, `BuscarCatalogoPredictivoQuery` |

---

## 5. Estructura de Carpetas del Monorepo Objetivo

```text
proyecto-tienda-ropa/
├── backend/                     # API Laravel 11 / PHP 8.2+ (Fase de Construcción)
│   └── app/
│       ├── Domain/              # Entidades, Value Objects e Interfaces (*RepositoryInterface)
│       ├── Application/         # Commands, Queries, Handlers y DTOs por módulo
│       ├── Infrastructure/      # Persistence (Eloquent/MySQL), Security (Sanctum), Export, Storage
│       └── Presentation/Http/   # Controllers, Requests, Resources, Middleware
├── web/                         # Cliente SPA + PWA React 18 + TypeScript (Fase de Construcción)
│   └── src/
│       ├── app/                 # Router, Providers, PWA Service Worker / IndexedDB
│       ├── features/            # auth, usuarios, inventario, ventas, reportes, catalogo
│       └── shared/              # Design System UI, httpClient, utils
├── database/                    # DDL oficial (schema.sql) y datos semilla (seeds.sql)
├── docs/                        # Especificación completa v2.2
├── informe/                     # Informe final en LaTeX
└── docker-compose.yml           # Orquestación local MySQL 8.0 + phpMyAdmin
```

---

## 6. Estándar de Nomenclatura y Codificación

### 6.1. Backend PHP (PSR-12 / PSR-4)
- **Clases e interfaces:** `PascalCase`; interfaces siempre con sufijo `Interface` (ej. `VentaRepositoryInterface`, **prohibido** el prefijo `I` estilo C#).
- **Commands / Queries / Handlers:** `VerboEntidadCommand`, `Consultar/ListarEntidadQuery`, `<Nombre>Handler`.
- **Métodos y variables:** `camelCase`; constantes en `MAYUSCULAS_CON_GUION_BAJO`.
- **Idioma:** Dominio de negocio en español (`Producto`, `Venta`, `Inventario`); términos de patrones en inglés (`Command`, `Query`, `Handler`, `RepositoryInterface`).

### 6.2. Frontend TypeScript / React
- **Componentes React:** `PascalCase` (`TerminalPosView.tsx`), un componente principal por archivo.
- **Hooks:** prefijo `use` + `camelCase` (`useRegistrarVenta`).
- **Tipos e interfaces:** `PascalCase` **sin prefijo `I`** (`ProductoDto`, `VentaRequest`).
- **Estilos:** Tailwind CSS (Mobile-first desde `360 px`); TypeScript en modo `strict`, ESLint + Prettier obligatorios.

### 6.3. Convenciones de Dominio Unificadas
- **SKU:** `[CAT]-[MOD]-[COL]-[TAL]` (ej. `CAM-OXF-AZM-M`), único en `variantes_producto.sku`.
- **Número de Ticket Interno:** `TICK-L{local_id}-{correlativo_6_digitos}` (ej. `TICK-L1-000145`), siempre con leyenda `"Comprobante de Control Interno — Sin Valor Tributario"` (`RF-76`).

---

## 7. Estándar de Base de Datos Relacional (MySQL 8.0 — 3FN)

### 7.1. Convenciones Oficiales (Sincronizadas con `database/schema.sql`)

| Objeto | Convención Oficial | Ejemplo en `schema.sql` |
|---|---|---|
| **Tablas** | `snake_case`, **plural**, minúsculas | `usuarios`, `productos`, `detalle_ventas` |
| **Columnas** | `snake_case` descriptivo | `nombre_completo`, `stock_actual`, `precio_venta` |
| **Clave primaria** | `id BIGINT UNSIGNED AUTO_INCREMENT` | `productos.id` |
| **Clave foránea** | `<entidad_singular>_id` + constraint `fk_` | `fk_ventas_local` (`local_id`) |
| **Índices y unicidad** | `idx_`, `uk_`, `ft_` (Full-Text) | `idx_productos_nombre`, `uk_local_variante`, `ft_productos_busqueda` |
| **Booleanos / Estados** | `TINYINT(1)` (`activo`, `bloqueado`, `sincronizado_nube`) o `ENUM` | `usuarios.activo`, `ventas.estado` |
| **Auditoría temporal** | `created_at`, `updated_at` (`TIMESTAMP`) | Presente en entidades maestras y operativas |
| **Motor y Charset** | `ENGINE=InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci` | Obligatorio en las 17 tablas |

### 7.2. Modelo Oficial de 17 Tablas Normalizadas (3FN)

| Grupo | Tablas (`database/schema.sql`) | Reglas Clave |
|---|---|---|
| **Seguridad y Sedes (2)** | `locales`, `usuarios` | `usuarios.rol ENUM('ADMINISTRADOR','VENDEDOR')`, `username` y `documento_identidad` únicos, `intentos_fallidos` y `bloqueado`. |
| **Catálogos Maestros (5)** | `categorias`, `marcas`, `tallas`, `colores`, `metodos_pago` | Listas cerradas (`RF-74`), `ON DELETE RESTRICT` para proteger integridad histórica. |
| **Prendas e Inventario (4)** | `productos`, `imagenes_producto`, `variantes_producto`, `inventario` | Índice `FULLTEXT (nombre, descripcion)` en `productos`; galería HD normalizada en `imagenes_producto`; `UNIQUE (producto_id, talla_id, color_id)` y `UNIQUE (local_id, variante_id)`. |
| **Ventas POS (3)** | `ventas`, `detalle_ventas`, `pagos_venta` | `ventas` incluye `client_uuid` (idempotencia offline), `descuento`, `estado ENUM('COMPLETADA','ANULADA')`, `motivo_anulacion`, `anulado_por`, `anulado_en`, `sincronizado_nube`; `pagos_venta` registra declarativamente `monto`, `monto_recibido` y `vuelto` (sin pasarela bancaria online). |
| **Kardex, Reportes y Auditoría (3)** | `ajustes_inventario`, `reportes_configuracion`, `auditoria` | `ajustes_inventario` guarda `stock_anterior` y `stock_resultante` (ingresos, mermas, correcciones, transferencias, anulaciones); `auditoria` es `INSERT ONLY`. |

---

## 8. Estándar de API REST (`/api/v1/`)

### 8.1. Diseño de Endpoints Oficiales (ver contrato completo en [`docs/api/openapi.yaml`](../api/openapi.yaml))

| Módulo | Verbo | Endpoint | Acceso / Rol |
|---|---|---|---|
| **M1 Auth** | `POST` | `/api/v1/auth/login` | Público (rate-limited) |
| **M1 Auth** | `POST` | `/api/v1/auth/logout` | Autenticado |
| **M1 Usuarios** | `GET / POST` | `/api/v1/usuarios` | `ADMINISTRADOR` |
| **M1 Usuarios** | `PUT` | `/api/v1/usuarios/{id}` | `ADMINISTRADOR` |
| **M1 Usuarios** | `PATCH` | `/api/v1/usuarios/{id}/desactivar` | `ADMINISTRADOR` |
| **M1 Usuarios** | `PATCH` | `/api/v1/usuarios/{id}/desbloquear` | `ADMINISTRADOR` |
| **M1 Usuarios** | `PATCH` | `/api/v1/usuarios/{id}/reset-password` | `ADMINISTRADOR` |
| **M2 Locales** | `GET` | `/api/v1/locales` | `ADMINISTRADOR`, `VENDEDOR` |
| **M2 Catálogos** | `GET / POST / PUT / DELETE` | `/api/v1/catalogos/{tipo}` (`categorias`, `marcas`, `tallas`, `colores`, `metodos-pago`) | Lectura: Auth / Escritura: `ADMINISTRADOR` |
| **M2 Productos** | `GET / POST / PUT / DELETE` | `/api/v1/productos` | Lectura: Auth / Escritura: `ADMINISTRADOR` |
| **M2 Inventario** | `GET` | `/api/v1/inventario` | `ADMINISTRADOR`, `VENDEDOR` |
| **M2 Inventario** | `GET / POST` | `/api/v1/inventario/ajustes` | Lectura Kardex (`RF-20`) y escritura: `ADMINISTRADOR` |
| **M2 Inventario** | `GET` | `/api/v1/inventario/alertas` | `ADMINISTRADOR` |
| **M3 Ventas** | `GET / POST` | `/api/v1/ventas` | `ADMINISTRADOR`, `VENDEDOR` (pago declarativo; sin pasarela) |
| **M3 Ventas** | `POST` | `/api/v1/ventas/sincronizar-lote` | `ADMINISTRADOR`, `VENDEDOR` (Offline `CU-10` con `client_uuid`) |
| **M3 Ventas** | `GET` | `/api/v1/ventas/{id}` | `ADMINISTRADOR`, `VENDEDOR` (mismo local) |
| **M3 Ventas** | `PATCH` | `/api/v1/ventas/{id}/anular` | `ADMINISTRADOR` (con reautenticación de clave) |
| **M4 Reportes** | `GET` | `/api/v1/reportes/ventas` | `ADMINISTRADOR` |
| **M4 Reportes** | `GET` | `/api/v1/reportes/ranking` | `ADMINISTRADOR` |
| **M4 Reportes** | `GET / POST` | `/api/v1/reportes/configuracion` | `ADMINISTRADOR` |
| **M4 Reportes** | `GET` | `/api/v1/reportes/exportar` | `ADMINISTRADOR` |
| **M4 Auditoría** | `GET` | `/api/v1/auditoria` | `ADMINISTRADOR` |
| **M5 Público** | `GET` | `/api/v1/catalogo` | **Público sin autenticación (`RF-67`, solo informativo)** |
| **M5 Público** | `GET` | `/api/v1/catalogo/{producto_id}` | **Público sin autenticación (`RF-69`, `RF-70`)** |
| **M5 Público** | `GET` | `/api/v1/catalogo/buscar` | **Público sin autenticación (`RF-68`)** |
| **Salud / 12-Factor** | `GET` | `/api/v1/health/live` | **Público (Liveness probe Cloud-Ready)** |
| **Salud / 12-Factor** | `GET` | `/api/v1/health/ready` | **Público (Readiness probe BD / dependencias)** |

### 8.2. Formato de Respuesta y CORS
- Prefijo obligatorio: **`/api/v1/`**, recursos en **plural y español**.
- Estructura estándar JSON: `{ "request_id": "...", "data": ..., "message": "...", "errors": null }`.
- **CORS y Autenticación:** Lista blanca de orígenes por entorno; autenticación obligatoria en todas las rutas **salvo** `/api/v1/auth/login` y los endpoints públicos de solo lectura `/api/v1/catalogo/*` (que nunca exponen `precio_compra` ni datos de usuarios).

---

## 9. Estándar de Seguridad Web (OWASP Top 10)

| Control | Lineamiento Obligatorio |
|---|---|
| **Autenticación Dual (Laravel Sanctum)** | (1) **Modo SPA Web:** Cookies `HttpOnly`, `Secure`, `SameSite=Lax` + CSRF para navegador. (2) **Modo API / POS:** Personal Access Token (`Authorization: Bearer <token>`) para terminales POS y sincronización offline (`CU-10`). Vigencia máxima **8 horas** con cierre por inactividad configurable de **30 minutos** en mostrador. |
| **Fuerza Bruta (`RF-06`)** | Bloqueo preventivo exacto al **3er intento fallido consecutivo** + rate limiting por IP/usuario. Solo el Administrador puede desbloquear (`RF-14`). |
| **Autorización RBAC (`RF-08`)** | Validación estricta en middleware/policies en servidor (`HTTP 403 Forbidden`). Un Vendedor solo opera en su `local_id` asignado (prevención IDOR/BOLA). |
| **Integridad de Precios (OWASP API3)** | En `POST /api/v1/ventas`, el backend **siempre consulta `productos.precio_venta` y `precio_compra` desde BD**, ignorando precios enviados por el cliente. |
| **Contraseñas (`RNF-03`)** | Hash `Bcrypt` (coste ≥ 12) o `Argon2id` con salt único por usuario; nunca en texto plano, logs ni respuestas API. |
| **Inyección SQL / XSS** | Consultas parametrizadas (Eloquent / Query Builder); escape por defecto de React; encabezados `CSP`, `HSTS` y `X-Content-Type-Options`. |
| **Respaldos y Secretos (`RNF-01`)** | Backup **diario** automático en nube + archivo mensual con pruebas de restauración; credenciales exclusivamente en `.env` (nunca hardcodeadas). |
| **Observabilidad 12-Factor** | Logs JSON estructurados por línea a `stdout` con `request_id` único y enmascaramiento automático `[REDACTED]` de contraseñas/tokens; manejo limpio de `SIGTERM`. |

---

## 10. Control de Versiones, CI/CD y Pruebas

### 10.1. Trunk-Based Development (TBD) y Conventional Commits
- Política oficial (ver [`docs/adr/0001-trunk-based-development.md`](../adr/0001-trunk-based-development.md)): **Trunk-Based Development (TBD)** sobre `main` protegida (siempre desplegable, con tags SemVer `vX.Y.Z`) y ramas efímeras de vida corta (< 24 h): `feature/<modulo>-<descripcion>` y `fix/<descripcion>`. *(Las ramas históricas `develop` y `release/*` corresponden a la etapa documental v2.2 previa).*
- **Prohibido** hacer push directo a `main`; toda integración requiere Pull Request revisado con Protocolo HRT (`[Bloqueante]`, `[Importante]`, `[Nit]`, `[Pregunta]`, `P0–P3`, cierre `LGTM`) y CI en verde.
- Commits en formato **Conventional Commits en español** (`feat(ventas): ...`, `fix(auth): ...`, `docs(bd): ...`, `test(pos): ...`).

### 10.2. Estrategia de Pruebas (TDD + IEEE 829 / ISTQB)

| Tipo de Prueba | Alcance | Herramienta | Meta |
|---|---|---|---|
| **Unitarias Backend (TDD)** | Ciclo estricto `RED → GREEN → REFACTOR`, AAA y Fakes en memoria sobre Dominio y Aplicación | PHPUnit + `phpdbg`/`pcov` | **≥ 80 %** (gate bloqueante CI) |
| **Unitarias Frontend** | Hooks, validadores y componentes React | Vitest + Testing Library | ≥ 70% en lógica cliente |
| **Integración API / BD** | Endpoints `/api/v1/*`, contrato OpenAPI 3.1 y transacciones ACID MySQL | PHPUnit + `@redocly/cli lint` | 100% de endpoints críticos |
| **E2E y Aceptación** | Flujos `CU-01` a `CU-15` y `CP-01` a `CP-77` + `CP-NF-01..14` | Playwright / Smoke HTTP | 100% flujos críticos en verde |
| **Validación Documental CI & GHCR** | Markdown, enlaces, PlantUML, Mermaid, DDL MySQL 8.0, Redocly, Docker `no-root` y publish GHCR | GitHub Actions (`docs-validation.yml`, `publish-image.yml`) | 0 errores bloqueantes (sin `|| true`) |
