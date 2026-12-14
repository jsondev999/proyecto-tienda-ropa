## 📌 Resumen y Trazabilidad

- **Issue / Task vinculada:** `Closes #`
- **ID de Tarea / HU / RF:** *(ej. `TSK-01.3` · `HU-01` · `RF-06`)*
- **Tipo de rama (TBD < 24 h):** `feature/...` / `fix/...`

---

## 🧪 HUD de TDD y Verificación Automatizada

- [ ] **RED → GREEN → REFACTOR:** Se escribió primero la prueba fallida antes de implementar la regla de negocio.
- [ ] **Estructura AAA:** Pruebas organizadas en *Arrange – Act – Assert* con **Fakes/Stubs en memoria** (milisegundos).
- [ ] **Cobertura ≥ 80 %:** Verificada localmente con `phpdbg -qrr backend/bin/run-coverage.php` (o `pcov` en CI).
- [ ] **OpenAPI 3.1.0:** `npx --no-install redocly lint docs/api/openapi.yaml` pasa con `0` errores (si aplica).
- [ ] **Observabilidad 12-Factor:** Logs JSON a `stdout` incluyen `request_id` y enmascaran secretos con `[REDACTED]`.

---

## 🤝 Revisión Cruzada — Protocolo HRT (Humildad · Respeto · Confianza)

> El revisor clasifica cada observación con etiqueta y severidad:
> - `[Bloqueante]` (`P0` Crítica / `P1` Alta): Impide el merge hasta corregir con prueba TDD.
> - `[Importante]` (`P2` Media): Riesgo técnico, de mantenibilidad o incumplimiento parcial de estándar.
> - `[Nit]` (`P3` Baja): Mejora cosmética o de estilo menor.
> - `[Pregunta]`: Duda técnica para clarificar intención sin tono punitivo.

| ID | Etiqueta y Severidad | Archivo / Línea | Descripción del Hallazgo | Estado / Remediación TDD |
|---|---|---|---|---|
| `OBS-01` | `[Bloqueante] / P0` | *(ej. archivo:L10)* | *(Pendiente de revisión)* | *(Pendiente / Corregido)* |

- [ ] **Cierre de Revisión:** Comentarios `[Bloqueante]` e `[Importante]` resueltos en verde y aprobación explícita **`LGTM`**.

---

## ✅ Checklist Definition of Done (DoD)

- [ ] Cumple Clean Architecture (4 capas) + CQRS sin acoplar Dominio a BD/framework.
- [ ] Cero secretos, `.env` ni imágenes `:latest` agregadas.
- [ ] Pipeline CI en GitHub Actions en verde (Markdown, Links, UML/Mermaid, MySQL, Redocly, PHPUnit, Docker).
