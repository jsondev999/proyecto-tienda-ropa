# Registro de Cambios (Changelog)

Todos los cambios notables de **SYSELL Web v2.0 (*Machi's*)** se documentan en este archivo siguiendo [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y [Semantic Versioning 2.0.0](https://semver.org/lang/es/).

## [Unreleased]

### Planificado
- Implementación de vistas UI restantes de Sprint 1 (`TSK-02.3`, `TSK-03.3`, `TSK-04.3`, `TSK-05.2`) y Sprints 2–4 sobre Clean Architecture + CQRS y React PWA.

---

## [0.2.0-rc.2] — 2026-12-14

### Added (Agregado)
- **Compuerta de Cierre Milestone M1 (`TSK-05.3`):** Acta formal en [`docs/sprints/sprint_review_1_cierre_m1.md`](docs/sprints/sprint_review_1_cierre_m1.md) y suite end-to-end `Sprint1M1GateCasosPruebaTest` cubriendo `CP-16` (`RF-16`) y `CP-39` (`RF-39`) con **91 tests, 663 assertions** (**92.35 %** cobertura PHPUnit) y **21/21 pruebas Vitest**.
- **Filtro Tarifario Público (`RF-39`):** Parámetros `precio_min` y `precio_max` en `GET /api/v1/catalogo` (`ListarCatalogoPublicoQuery`/`Handler`, `PdoCatalogoPublicoRepository`, `InMemoryCatalogoPublicoRepository`) con validación `HTTP 422` ante rangos inválidos o no numéricos.
- **Edición Protegida e Integración Catálogos/Prendas (`PRs #86`–`#88` · `TSK-03.4`, `TSK-04.4`, `TSK-05.1`):** `ActualizarProductoCommand`/`Handler` (`PUT /api/v1/productos/{id}` preservando SKU y validando `precio_venta > precio_compra`) y suites funcionales `CP-15`, `CP-17`, `CP-19`, `CP-26..34`, `CP-74`.

---

## [0.2.0-rc.1] — 2026-12-14

### Added (Agregado)
- **Maquetación Interactiva Fiel (`maquetacion/`):** Prototipo navegable por hash sin botones de simulación ni salidas externas, con 11 modales nativos `<dialog>`, contraste WCAG 2.1 AA y vitrina pública sin exposición de costos (`PR #73`).
- **Monorepo Frontend y Contenedor Web No-Root (`web/`):** Cliente React 18 + TypeScript estricto + Vite 6 + Tailwind CSS 3 + Vitest, Design System *Machi's* (`#F7F6F2`, `#0F3D5E`), `web/package-lock.json`, `web/Dockerfile` multi-stage (`nginxinc/nginx-unprivileged` UID 101, `SIGTERM`, `/healthz`) y servicio `web` en `docker-compose.yml` (`PR #74` · `S0-04`).
- **Observabilidad y Cliente HTTP Tipado:** Degradación automática de `/api/v1/health/ready` a `HTTP 503` ante `SIGTERM` (`SignalHandler::markShuttingDown`) y `createHttpClient` con soporte dual Sanctum (`spa_cookie` / `pos_token`), `X-Request-Id` y `ApiError` (`PR #75` · `TSK-01.1`).
- **Autenticación Dual, RBAC y Usuarios (`backend/` y `web/`):** Entidades `Usuario`/`Local`, migraciones `0001..0002`, `LoginCommandHandler` (`Bcrypt` coste 12, bloqueo 3.er fallo `RF-06`), `LoginView.tsx`, `CheckRoleMiddleware` + `LocalIsolationGuard` (`RF-08`), CRUD `/api/v1/usuarios/*` (`RF-73`) y suite QA RBAC `CP-07..14` (`PRs #76, #77, #78, #80, #81, #83`).
- **Catálogos Maestros y Productos/SKU:** Migraciones `0003..0007`, endpoints `/api/v1/catalogos/{tipo}` + `/api/v1/locales` (`RF-28`), `RegistrarProductoConVariantesHandler`, `SkuGenerator` y baja protegida `RF-17` (`PRs #79, #82, #84`).

### Changed (Modificado)
- **Pipeline CI/CD (`docs-validation.yml`):** Gate `Frontend React/TS Lint, Vitest & Build` y verificación Docker no-root conjunta de `sysell-api` y `sysell-web`.

---

## [0.1.0-mvp] — 2026-12-12

### Added (Agregado)
- **Gobernanza GitHub y TBD:** `CONTRIBUTING.md`, `SECURITY.md`, `CODE_OF_CONDUCT.md`, `CHANGELOG.md`, `.editorconfig`, `.github/CODEOWNERS`, `.github/PULL_REQUEST_TEMPLATE.md` (con HUD TDD + HRT), plantillas YAML de Issues (`task`, `bug_report`, `impediment`) y ADRs `0001` a `0004` en `docs/adr/`.
- **Rúbrica y Verificador Automatizado:** `docs/rubrica_verificacion_unidad2.md` (100 pts / 8 compuertas) y `scripts/verify_unidad2.py` con smoke test HTTP real.
- **Observabilidad y Code Review:** Matriz 12-Factor (`docs/arquitectura_12_factor.md`) y Matriz de Code Review cruzado HRT (`docs/code_review_matriz_hrt.md`, `OBS-01`..`OBS-04`).
- **Slice Vertical Crítico MVP (`backend/`):** Arquitectura Clean Architecture (4 capas) + CQRS en PHP 8.2+ cubriendo `/api/v1/health/live`, `/api/v1/health/ready`, `/api/v1/auth/login` (bloqueo exacto al 3.er fallo `RF-06`), `/api/v1/catalogo/*` (sin `precio_compra`), `/api/v1/ventas` (ACID `FOR UPDATE`, anti-API3, `client_uuid`, `409`/`422`, ticket `RF-76`), logs JSON `stdout` con `request_id` + `[REDACTED]`, manejo `SIGTERM` y suite PHPUnit TDD (`>= 80%` cobertura).
- **Docker Cloud-Ready y CI/CD GHCR:** `backend/Dockerfile` multi-stage con usuario no-root `10001`, `.dockerignore` (raíz y `backend/`), `healthcheck` en MySQL/API en `docker-compose.yml` y workflow `.github/workflows/publish-image.yml` hacia GHCR (`packages: write` solo en `main`).

### Changed (Modificado)
- **Unificación SSOT de Roles:** Alineados `README.md`, `acuerdo_trabajo_equipo.md`, `guia_informe_final_rubrica_esis.md`, `matriz_tasks_sprint_backlog.md` e informe LaTeX.
- **OpenAPI 3.1.0 Design-First (`docs/api/openapi.yaml`):** Eliminados `nullable: true` inválidos, añadidos `operationId` únicos en 37 operaciones, completados todos los `requestBody` y esquemas de respuesta, `writeOnly`/`readOnly`, `request_id`, paginación explícita, `409 Conflict` y generada la referencia estática `docs/api/api-reference.html` validada con `@redocly/cli lint`.
- **Hardening de CI (`docs-validation.yml` y `scripts/render_diagrams.sh`):** Fijadas versiones exactas (sin `:latest` ni `releases/latest`), `npm ci` con `package-lock.json`, gate `@redocly/cli lint` bloqueante y job PHPUnit + Docker smoke test.
