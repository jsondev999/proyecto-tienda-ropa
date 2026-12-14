# Protocolo y Matriz de Code Review Cruzado — HRT + TDD (`OBS-01..N`)

> **Marco:** Semana 13 — Code Review Cruzado con TDD  
> **Principios Rectores (HRT):** **Humildad** (el código es colectivo) · **Respeto** (crítica al código basada en evidencia, jamás a la persona) · **Confianza** (transparencia radical).

---

## 1. Taxonomía Oficial de Comentarios y Severidad

| Etiqueta | Severidad | Significado y Acción Obligatoria |
|---|---|---|
| `[Bloqueante]` | **`P0` (Crítica) / `P1` (Alta)** | Vulnerabilidad OWASP, error transaccional ACID, violación de contrato OpenAPI, fuga de secretos o fallo de TDD. **Impide el merge** hasta escribir la prueba que lo reproduce y corregirlo. |
| `[Importante]` | **`P2` (Media)** | Deuda técnica relevante, acoplamiento indebido entre capas Clean Architecture, falta de log estructurado o edge case sin cubrir. Debe corregirse en el PR salvo ticket explícito aprobado. |
| `[Nit]` | **`P3` (Baja)** | Mejora menor de legibilidad, nomenclatura o formato sin impacto funcional. No bloquea el merge si el autor acuerda atenderlo. |
| `[Pregunta]` | **Informativa** | Consulta constructiva para aclarar decisiones de negocio o supuestos antes de emitir juicio. |

### Regla de Cierre (`LGTM`)
Un revisor cruzado solo emite **`LGTM`** (*Looks Good To Me*) cuando:
1. El HUD TDD del PR confirma `RED → GREEN → REFACTOR` con pruebas AAA y cobertura `>= 80%`.
2. Todas las observaciones `OBS-XX` clasificadas como `[Bloqueante]` o `[Importante]` tienen estado **`Corregido + Test TDD`**.
3. El verificador `scripts/verify_unidad2.py` y el pipeline CI reportan `0` fallos.

---

## 2. Registro de Revisión Cruzada — Incremento MVP (`v0.1.0-mvp`)

**PR de Referencia:** Slice Vertical MVP (OpenAPI 3.1 + Auth Sanctum + Catálogo Público + Venta POS + Docker 12-Factor)  
**Autor:** Aron Cachicatari (Tech Lead / Dev) · **Revisores Cruzados:** Giorgini Disalvatore (QA Lead / SM), Johan Mamani (PO)

| ID | Etiqueta / Severidad | Archivo / Componente | Observación Técnica Constructiva | Remediación vía TDD (`RED → GREEN → REFACTOR`) | Estado |
|---|---|---|---|---|---|
| **`OBS-01`** | `[Bloqueante] / P0` | `docs/api/openapi.yaml` | Se detectaron 5 propiedades `nullable: true` inválidas en OpenAPI 3.1.0, `0` `operationId`, `0` schemas JSON en respuestas y ausencia de `/health/live` y `/health/ready`. | Se refactorizó `openapi.yaml` a JSON Schema 2020-12 (`type: ["...", "null"]`), `37` `operationId` únicos, `writeOnly`/`readOnly`, `409 Conflict` y certificación con `@redocly/cli lint`. | ✅ Corregido (`LGTM`) |
| **`OBS-02`** | `[Bloqueante] / P0` | `backend/app/Application/Ventas/RegistrarVentaHandler.php` | ¿Qué ocurre si un cliente manipula `precio_unitario` en el JSON de venta (`OWASP API3`) o reintenta una venta offline ya registrada con el mismo `client_uuid`? | Se escribió primero `RegistrarVentaHandlerTest::testIgnoraPrecioClienteYUsaPrecioServidorEIdempotenciaUuid` (RED), se implementó lectura estricta desde BD y retorno idempotente (GREEN). | ✅ Corregido (`LGTM`) |
| **`OBS-03`** | `[Importante] / P2` | `backend/app/Infrastructure/Observability/StructuredJsonLogger.php` | Al registrar peticiones de `/auth/login` o `/ventas/{id}/anular`, los logs JSON podrían filtrar `password` o cabeceras `Authorization` si no se sanitiza el contexto de forma recursiva. | Se añadió `StructuredJsonLoggerTest::testRedactaSecretosRecursivamente` (RED) y redacción automática `[REDACTED]` con `request_id` único a `stdout` (GREEN). | ✅ Corregido (`LGTM`) |
| **`OBS-04`** | `[Nit] / P3` | `docker-compose.yml` y `scripts/render_diagrams.sh` | El uso de `phpmyadmin:latest` e imágenes Docker sin etiqueta rompe reproducibilidad Cloud-Ready (Semana 14). | Se fijaron tags explícitos (`mysql:8.0.41`, `phpmyadmin/phpmyadmin:5.2.2`, `plantuml:1.2025.2`, `mermaid-cli:11.4.2`) y se añadió `healthcheck` + `condition: service_healthy`. | ✅ Corregido (`LGTM`) |

**Dictamen Final de Revisión Cruzada:** **`LGTM`** — Cero hallazgos `P0`/`P1`/`P2` abiertos; suite TDD verde con cobertura `>= 80%`.
