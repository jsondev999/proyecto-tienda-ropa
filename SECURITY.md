# Política de Seguridad — SYSELL Web v2.0

## 1. Versiones Soportadas

| Versión | Estado de Soporte | Observación |
|---|---|---|
| `0.1.0-mvp` / `main` | ✅ Soportada | Rama activa con contrato OpenAPI 3.1.0, TDD y controles OWASP |
| `docs-v1.0` (`docs/legacy_v1.0/`) | ❌ Sin soporte | Material histórico académico archivado |

---

## 2. Controles Obligatorios de Seguridad por Diseño (OWASP Top 10 / API Top 10)

1. **Autenticación y Fuerza Bruta (`RF-06`, `RNF-07`):**
   - Laravel Sanctum dual (Cookie `HttpOnly` + `SameSite=Lax` para SPA / Bearer PAT con vigencia máxima 8 h para POS).
   - Bloqueo preventivo exacto al **3.er intento fallido consecutivo** y mensajes de error genéricos sin enumeración de cuentas.
2. **Autorización RBAC y Anti-IDOR (`RF-08`):**
   - Validación en servidor de roles (`ADMINISTRADOR`, `VENDEDOR`) y aislamiento estricto por `local_id`.
3. **Integridad de Precios (OWASP API3 — Price Tampering):**
   - El backend consulta siempre `precio_venta` y `precio_compra` desde la base de datos ignorando montos enviados desde el cliente.
4. **Proyección Pública Segura (`RF-67..72`):**
   - El catálogo digital público nunca expone `precio_compra`, costos, datos de usuarios ni tokens.
5. **Logs y Secretos (12-Factor & `RNF-03`):**
   - Contraseñas almacenadas exclusivamente con Bcrypt (`cost >= 12`).
   - Prohibido versionar `.env`, tokens o contraseñas en claro.
   - Los logs estructurados JSON hacia `stdout` enmascaran automáticamente campos sensibles (`password`, `token`, `authorization`, `secret`) con `[REDACTED]`.

---

## 3. Reporte Responsable de Vulnerabilidades

Si detectas una vulnerabilidad o exposición de credenciales:

1. **NO** publiques detalles de explotación en Issues públicos.
2. Abre un reporte privado al equipo mediante GitHub Security Advisories o contacta directamente al Líder Técnico (`Aron Rene Cachicatari Quito`) y al QA Lead (`Giorgini Disalvatore Pacci Perez`) siguiendo el canal oficial del equipo.
3. Incluye pasos mínimos de reproducción y severidad estimada (`P0 Crítica` / `P1 Alta`). El equipo acusará recibo en **≤ 24 horas** y publicará el parche vía rama efímera `fix/` con prueba de regresión TDD.
