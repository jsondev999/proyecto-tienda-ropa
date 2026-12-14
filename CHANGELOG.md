# Registro de Cambios (Changelog)

Todos los cambios notables de **SYSELL Web v2.0 (*Machi's*)** se documentan en este archivo siguiendo [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y [Semantic Versioning 2.0.0](https://semver.org/lang/es/).

## [Unreleased]

### Planificado
- Implementación progresiva de los Sprints 2–4 sobre la arquitectura Clean Architecture + CQRS y React PWA.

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
