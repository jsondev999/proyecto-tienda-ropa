# Acta de Sprint Review 1 — Cierre de Milestone M1 (`TSK-05.3`)

> **Proyecto:** SYSELL Web v2.0 — *Machi's* (Indumentaria Masculina, Tacna)  
> **Fecha de Revisión:** 2026-12-14  
> **Compuerta:** `TSK-05.3` (GitHub `#26` · Linear `SYS-25`) — Cierre Milestone `M1 — Base & Catálogo (Sprint 1)`  
> **Responsable / Product Owner:** Johan Mamani · **Tech Lead:** Aron Cachicatari · **QA:** Giorgini Disalvatore  

---

## 1. Resumen Ejecutivo del Incremento (Sprint 1)

Se completó la verificación integral de backend, contratos API, seguridad RBAC/IDOR y casos de prueba funcionales del **Milestone M1 (Sprint 1)**, culminando con la compuerta **`TSK-05.3`** (`CP-16` y `CP-39`) y dejando listo el corte pre-release **`v0.2.0-rc.2`**.

### Capacidades Verificadas en `develop` (`PRs #72`–`#88` + `TSK-05.3`)
1. **Arquitectura Base y Observabilidad 12-Factor (`S0-04`, `TSK-01.1`):** Clean Architecture + CQRS en `backend/`, degradación `503 degraded` en `/api/v1/health/ready` ante `SIGTERM`, logs JSON con `request_id` + `[REDACTED]`, monorepo `web/` con Design System *Machi's*, cliente HTTP tipado dual Sanctum y Docker no-root (`sysell-api` + `sysell-web`).
2. **Autenticación Dual y Bloqueo Preventivo (`TSK-01.2`, `TSK-01.3`, `TSK-01.4`):** Entidades `Usuario`/`Local`, migraciones `0001..0002`, `Bcrypt` coste 12, bloqueo preventivo al 3.er fallo consecutivo (`RF-06`), cookies `HttpOnly` + tokens `Bearer` y vista `LoginView.tsx`.
3. **RBAC y Gestión de Usuarios (`TSK-02.1`, `TSK-02.2`, `TSK-02.4`):** `CheckRoleMiddleware`, `LocalIsolationGuard` (`RF-08` anti-IDOR L1/L2), CRUD `/api/v1/usuarios/*` (`desactivar`, `desbloquear`, `reset-password` `RF-73`) y suite de seguridad `CP-07..14`.
4. **Catálogos Maestros, Prendas/SKU y Tarifario (`TSK-03.1`, `TSK-03.2`, `TSK-03.4`, `TSK-04.2`, `TSK-04.4`, `TSK-05.1`, `TSK-05.3`):** Migraciones `0003..0007`, endpoints `/api/v1/catalogos/{tipo}` + `/api/v1/locales` (`RF-28`), `SkuGenerator` (`[CAT]-[MOD]-[COL]-[TAL]`), baja protegida `RF-17`, edición `PUT /api/v1/productos/{id}` (`CP-16`) y filtro público por rango de precios `precio_min` / `precio_max` (`CP-39`).

---

## 2. Evidencia de Pruebas y Compuertas de Calidad

| Compuerta / Suite | Alcance Cubierto | Resultado Verificado |
|---|---|---|
| **Compuerta M1 (`Sprint1M1GateCasosPruebaTest`)** | `CP-16` (`RF-16` edición + reflejo inmediato en catálogo y POS) y `CP-39` (`RF-39` filtro inclusivo `S/ 50.00`–`S/ 120.00` y rechazo `422`) | **2 tests, 30 assertions PASS** |
| **Suite Backend PHPUnit TDD (`phpdbg -qrr`)** | `CP-01..CP-17`, `CP-19`, `CP-26..CP-34`, `CP-39`, `CP-73`, `CP-74` + Integración PDO/HTTP | **91 tests, 663 assertions PASS** · **92.35 %** cobertura (`2268 / 2456` sentencias en `86` archivos) |
| **Suite Frontend `web/`** | `tsc --noEmit`, `eslint .`, Vitest (`formatters`, `Button`, `App`, `httpClient`, `healthApi`, `authApi`, `LoginView`) y `vite build` | **7 archivos, 21/21 pruebas PASS** |
| **Integridad Documental & OpenAPI 3.1.0** | `markdownlint-cli2`, enlaces locales, `@redocly/cli lint`, DDL MySQL 8.0 y smoke HTTP | `verify_unidad2.py`: **100 / 100 pts** (`0 / 8` gates fallidos) |

---

## 3. Transparencia de Alcance y Continuidad hacia Milestone M2

- Las vistas frontend paralelas pendientes del carril UI (`TSK-02.3` `GestionUsuariosView`, `TSK-03.3` Catálogos UI, `TSK-04.3` `ProductoFormView`, `TSK-05.2` Modal edición/rango precios en React) cuentan con guía visual completa en [`maquetacion/index.html`](../../maquetacion/index.html) y contratos `/api/v1/*` cerrados en backend para completarse en paralelo en el arranque del **Sprint 2 (Milestone M2)**.
- Con el cierre de `TSK-05.3` quedan formalmente desbloqueadas las tareas de arranque de **Milestone M2**:
  - **`TSK-18.1`** (Bitácora inmutable `auditoria` `INSERT ONLY` + `AuditoriaService`) — *Ruta Crítica*
  - **`TSK-06.1`** (`BuscarInventarioQuery` multilocal L1/L2 con `FULLTEXT`) — *Ruta Crítica*
  - **`TSK-18.3`** y **`TSK-06.3`** (Vistas React de Auditoría e Inventario Multilocal)
