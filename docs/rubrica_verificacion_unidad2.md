# Rúbrica Extensa de Certificación — Unidad II, Rúbrica ESIS y Estándares DevOps (SYSELL Web v2.0)

> **Propósito:** Instrumento de evaluación independiente de **100 puntos + 8 Compuertas Bloqueantes (Zero-Defect Gates)** para verificar de forma determinística, reproducible y automatizable (`scripts/verify_unidad2.py`) el cumplimiento integral de la **Rúbrica Oficial ESIS** y las **Semanas 11–16** de Ingeniería de Software I.  
> **Regla de Certificación:** Para aprobar la auditoría se exige puntaje **100 / 100** y **0 compuertas bloqueantes fallidas** (`G1`–`G8 = PASS`).

---

## 📊 Resumen de Ponderación y Compuertas

| Dimensión | Alcance Auditado | Puntaje Máx. | Compuerta (`Gate`) | Verificación Automática |
|---|---|:---:|:---:|---|
| **D1** | Consistencia SSOT de Roles y Documentación Base | **10** | `G1` | Coincidencia exacta en 5 documentos |
| **D2** | Gobernanza GitHub, TBD, ADRs, Lockfiles y SemVer | **15** | `G2` | Presencia, estructura y `git tag` |
| **D3** | Contrato OpenAPI 3.1.0 Design-First Certificado | **15** | `G3` | Redocly lint `0` errores + esquema completo |
| **D4** | Slice Vertical MVP (`backend/`) + TDD (≥ 80%) + Smoke HTTP | **20** | `G4` | PHPUnit + `phpdbg` ≥ 80% + smoke HTTP real |
| **D5** | Code Review Cruzado Protocolo HRT y Matriz `OBS-01..N` | **10** | `G5` | Taxonomía HRT + `P0–P3` + HUD TDD + `LGTM` |
| **D6** | Arquitectura Cloud-Ready 12-Factor y Docker Seguro | **10** | `G6` | Sin `:latest`, `no-root`, `healthcheck`, `SIGTERM` |
| **D7** | CI/CD Estricto y Workflow Independiente GHCR | **10** | `G7` | Pinning CI + Redocly + PHPUnit + `publish-image.yml` |
| **D8** | Trazabilidad Backlog, Linters, Informe PDF e Higiene Git | **10** | `G8` | `markdownlint`, enlaces, `main.pdf`, `.gitignore` |
| **TOTAL** | **8 Dimensiones / 40 Criterios Verificables** | **100** | **8 Gates** | **`python3 scripts/verify_unidad2.py`** |

---

## 🔍 Desglose Detallado de los 40 Criterios Verificables

### Dimensión D1 — Consistencia SSOT de Roles y Documentación Base (10 pts · Gate `G1`)

| ID | Criterio Verificable | Evidencia / Condición de Aprobación | Pts |
|---|---|---|---:|
| `D1.1` | Rol unificado de **Johan Anibal Mamani Catacora** | Figura exclusivamente como **Product Owner / Jefe de Proyecto (PM / PO)** en [`README.md`](../README.md), [`acuerdo_trabajo_equipo.md`](acuerdos/acuerdo_trabajo_equipo.md), [`guia_informe_final_rubrica_esis.md`](guia_informe_final_rubrica_esis.md), [`matriz_tasks_sprint_backlog.md`](historias_de_usuario/matriz_tasks_sprint_backlog.md) y `informe/capitulos/capitulo2_marco_metodologico_swebok.tex` (sin asignarlo como Tech Lead). | 3 |
| `D1.2` | Rol unificado de **Aron Rene Cachicatari Quito** | Figura como **Líder Técnico (Tech Lead) / Desarrollador Full-Stack** en los 5 documentos oficiales. | 3 |
| `D1.3` | Roles unificados de **Luis Condori** y **Giorgini Disalvatore** | Luis figura como Analista Funcional / Diseñador UI/UX y Giorgini como Analista QA (QA Lead) / Scrum Master en los 5 documentos. | 2 |
| `D1.4` | Índice actualizado de artefactos Unidad II | [`README.md`](../README.md) enlaza esta rúbrica, ADRs, Matriz 12-Factor, Matriz HRT, `CONTRIBUTING.md`, `SECURITY.md` y `CHANGELOG.md`. | 2 |

### Dimensión D2 — Gobernanza GitHub, Trunk-Based Development, ADRs y SemVer (15 pts · Gate `G2`)

| ID | Criterio Verificable | Evidencia / Condición de Aprobación | Pts |
|---|---|---|---:|
| `D2.1` | Documentos comunitarios y de estándar obligatorios | Existen [`CONTRIBUTING.md`](../CONTRIBUTING.md), [`SECURITY.md`](../SECURITY.md), [`CODE_OF_CONDUCT.md`](../CODE_OF_CONDUCT.md), [`CHANGELOG.md`](../CHANGELOG.md) y [`.editorconfig`](../.editorconfig) con contenido sustantivo. | 3 |
| `D2.2` | Gobernanza GitHub en `.github/` | Existen `.github/CODEOWNERS`, `.github/PULL_REQUEST_TEMPLATE.md` y `.github/ISSUE_TEMPLATE/` con al menos 3 plantillas (`task.yml`, `bug_report.yml`, `impediment.yml`) más `config.yml`. | 3 |
| `D2.3` | Política oficial **Trunk-Based Development (TBD)** | [`acuerdo_trabajo_equipo.md`](acuerdos/acuerdo_trabajo_equipo.md) (§9.1) y [`estandares_arquitectura_desarrollo.md`](estandares_arquitectura/estandares_arquitectura_desarrollo.md) (§10.1) adoptan TBD (`main` protegida + ramas efímeras `< 24 h`) documentando la transición desde GitFlow. | 3 |
| `D2.4` | Registros de Decisión de Arquitectura (**ADRs**) | Existen `docs/adr/README.md` y `docs/adr/0001` a `0004` documentando TBD, Clean Arch + CQRS PHP, Sanctum dual + bloqueo 3.er fallo, y pagos declarativos + idempotencia offline. | 2 |
| `D2.5` | Lockfiles determinísticos en raíz y backend | Existen `package-lock.json` en raíz y `backend/composer.lock` válidos y versionados. | 2 |
| `D2.6` | Etiquetado SemVer real en Git | `git tag --list` contiene al menos una etiqueta SemVer anotada que cumple `^v[0-9]+\.[0-9]+\.[0-9]+`. | 2 |

### Dimensión D3 — Contrato OpenAPI 3.1.0 Design-First Certificado (15 pts · Gate `G3`)

| ID | Criterio Verificable | Evidencia / Condición de Aprobación | Pts |
|---|---|---|---:|
| `D3.1` | Cumplimiento JSON Schema 2020-12 (`openapi: 3.1.0`) | `openapi == "3.1.0"` y **0 ocurrencias** de la clave inválida `nullable` en [`docs/api/openapi.yaml`](api/openapi.yaml). | 2 |
| `D3.2` | `operationId` único en el 100 % de operaciones | Todas las operaciones HTTP (≥ 37 incluyendo `/health/live` y `/health/ready`) tienen `operationId` único no vacío. | 3 |
| `D3.3` | Endpoints Cloud-Ready `/health/live` y `/health/ready` | Declarados en `paths` con `security: []`, respuestas tipadas `200` (y `503` en `/health/ready`). | 2 |
| `D3.4` | Contratos completos (`requestBody` y `responses`) | 100 % de operaciones definen `schema` en `responses`; todas las mutaciones con payload (`POST`/`PUT`/`PATCH` salvo `logout`) definen `requestBody` tipado; paginación `page`/`pageSize` en listados. | 3 |
| `D3.5` | Segregación OWASP, `request_id` y `409 Conflict` | `writeOnly: true` en contraseñas, `readOnly: true` en IDs/timestamps, campo `request_id` en respuestas/errores, `409` en reglas de negocio (`POST /inventario/ajustes`, `POST /ventas`) y ausencia de `precio_compra` en `/catalogo*`. | 2 |
| `D3.6` | Lint bloqueante Redocly y referencia HTML generada | `npx --no-install redocly lint docs/api/openapi.yaml` finaliza con exit code `0` y existe [`docs/api/api-reference.html`](api/api-reference.html). | 3 |

### Dimensión D4 — Slice Vertical Crítico MVP en `backend/` + TDD (≥ 80%) + Smoke HTTP (20 pts · Gate `G4`)

| ID | Criterio Verificable | Evidencia / Condición de Aprobación | Pts |
|---|---|---|---:|
| `D4.1` | Estructura Clean Architecture (4 capas) + CQRS | Existen `backend/app/Domain`, `Application`, `Infrastructure` y `Presentation/Http`, más `backend/composer.json` con PSR-4 `"Sysell\\": "app/"`. | 3 |
| `D4.2` | Bloqueo exacto al 3.er fallo (`RF-06`) + Sanctum dual | `LoginCommandHandler` incrementa `intentos_fallidos`, bloquea exactamente en el 3.er fallo consecutivo y emite mensajes genéricos (`RNF-07`). | 3 |
| `D4.3` | Catálogo público sin exposición de `precio_compra` | Endpoints `/api/v1/catalogo*` excluyen `precio_compra` en DTOs, repositorios y respuestas HTTP JSON. | 3 |
| `D4.4` | Venta POS ACID (`FOR UPDATE`, API3, `client_uuid`, `RF-76`) | `RegistrarVentaHandler` calcula precios desde repositorio (ignora precios del cliente), bloquea con `FOR UPDATE` en MySQL, soporta `client_uuid`, valida pagos (`422`) y stock (`409`), y genera ticket `TICK-L{id}-XXXXXX` sin campos SUNAT. | 4 |
| `D4.5` | Suite TDD AAA + Fakes con cobertura **≥ 80.0 %** | `phpdbg -qrr backend/bin/run-coverage.php` (local) / `pcov` (CI) pasa con `0` fallos y cobertura de líneas `>= 80.0%`. | 4 |
| `D4.6` | Smoke Test HTTP real y logs JSON 12-Factor `[REDACTED]` | Servidor `php -S` responde `200` (`/health/live`, `/health/ready`, `/catalogo`), `401` + `403` (3.er fallo), `201` (venta), `409` (stock insuficiente), `422` (pago descuadrado); stdout/log JSON incluye `request_id` y `[REDACTED]`. | 3 |

### Dimensión D5 — Code Review Cruzado Protocolo HRT y Matriz `OBS-01..N` (10 pts · Gate `G5`)

| ID | Criterio Verificable | Evidencia / Condición de Aprobación | Pts |
|---|---|---|---:|
| `D5.1` | Protocolo HRT formalizado en Working Agreement | [`acuerdo_trabajo_equipo.md`](acuerdos/acuerdo_trabajo_equipo.md) (§9.3) define Humildad/Respeto/Confianza, taxonomía `[Bloqueante]`, `[Importante]`, `[Nit]`, `[Pregunta]`, severidades `P0–P3` y cierre `LGTM`. | 3 |
| `D5.2` | Plantilla de PR con HUD TDD + Checklist HRT | `.github/PULL_REQUEST_TEMPLATE.md` incluye HUD TDD (`RED → GREEN → REFACTOR`, AAA, Fakes, ≥ 80%), tabla `OBS-01..N` y DoD. | 4 |
| `D5.3` | Matriz documentada de revisión cruzada `OBS-01..N` | [`docs/code_review_matriz_hrt.md`](code_review_matriz_hrt.md) registra observaciones reales clasificadas por severidad `P0–P3`, remediación TDD y cierre `LGTM`. | 3 |

### Dimensión D6 — Arquitectura Cloud-Ready 12-Factor y Docker Seguro (10 pts · Gate `G6`)

| ID | Criterio Verificable | Evidencia / Condición de Aprobación | Pts |
|---|---|---|---:|
| `D6.1` | Cero imágenes `:latest` ni sin tag fijado | `0` ocurrencias de `:latest` ni referencias Docker sin versión en `docker-compose.yml`, `backend/Dockerfile`, `scripts/render_diagrams.sh` y `.github/workflows/*.yml`. | 3 |
| `D6.2` | `Dockerfile` multi-stage `no-root` + `SIGTERM` + `.dockerignore` | `backend/Dockerfile` contiene `>= 2` etapas `FROM`, `USER` distinto de `root`, `HEALTHCHECK` y `STOPSIGNAL SIGTERM`; existen `.dockerignore` en raíz y `backend/`. | 3 |
| `D6.3` | Healthcheck en MySQL y servicio `api` en `docker-compose.yml` | `mysql` define `healthcheck`; `phpmyadmin` y `api` dependen de `condition: service_healthy`; `api` expone `healthcheck` sobre `/api/v1/health/live`. | 2 |
| `D6.4` | Matriz de Auditoría 12-Factor verificada | [`docs/arquitectura_12_factor.md`](arquitectura_12_factor.md) cubre los 12 factores (`I` a `XII`) con evidencia exacta por archivo y comando. | 2 |

### Dimensión D7 — CI/CD Estricto y Workflow Independiente GHCR (10 pts · Gate `G7`)

| ID | Criterio Verificable | Evidencia / Condición de Aprobación | Pts |
|---|---|---|---:|
| `D7.1` | Permisos mínimos, `concurrency` y `workflow_dispatch` | `.github/workflows/docs-validation.yml` declara `permissions: contents: read`, `workflow_dispatch`, `concurrency` y `paths:` extendido (`backend/**`, `docker-compose.yml`, `package.json`, etc.). | 2 |
| `D7.2` | Reproducibilidad estricta en CI (sin `latest` ni globales libres) | Jobs usan `npm ci`, versión exacta de `plantuml` jar y `@mermaid-js/mermaid-cli`, sin `npm install -g` sin versión y sin `releases/latest`. | 2 |
| `D7.3` | Gates bloqueantes de OpenAPI, TDD ≥ 80% y Docker | `docs-validation.yml` ejecuta `redocly lint` real, PHPUnit con umbral de cobertura `>= 80%`, smoke HTTP y build Docker no-root. | 3 |
| `D7.4` | Workflow separado GHCR (`publish-image.yml`) | `.github/workflows/publish-image.yml` usa `packages: write` exclusivamente en `main` y publica `ghcr.io/.../sysell-api:<sha>` con registro de digest. | 3 |

### Dimensión D8 — Trazabilidad Backlog, Linters Documentales, Informe PDF e Higiene Git (10 pts · Gate `G8`)

| ID | Criterio Verificable | Evidencia / Condición de Aprobación | Pts |
|---|---|---|---:|
| `D8.1` | Backlog y Ruta Crítica actualizados con entregables Unidad II | [`matriz_tasks_sprint_backlog.md`](historias_de_usuario/matriz_tasks_sprint_backlog.md) y [`ruta_critica_y_dependencias.md`](sprints/ruta_critica_y_dependencias.md) incorporan tareas/DoD de TBD, Redocly, TDD, HRT, 12-Factor y GHCR. | 3 |
| `D8.2` | Linters Markdown y Enlaces Internos en 0 errores | `markdownlint-cli2` (incluyendo `MD051`) y verificación de enlaces locales sin fallos bloqueantes. | 3 |
| `D8.3` | Informe académico LaTeX compilado y actualizado | `informe/capitulos/capitulo10_devops_conclusiones.tex` documenta el pipeline Unidad II y [`informe/main.pdf`](../informe/main.pdf) existe actualizado sin residuos `.aux/.log/.toc/.out`. | 2 |
| `D8.4` | Higiene del repositorio (`.gitignore` y `guias/`) | `.gitignore` previene `guias/` y artefactos temporales (`backend/vendor/`, `node_modules/`, `backend/coverage.xml`). | 2 |
