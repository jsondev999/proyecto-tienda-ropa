# ADR-0003: Autenticación Dual Laravel Sanctum y Bloqueo Exacto al 3.er Fallo (RF-06)

- **Estado:** Aceptado
- **Fecha:** 2026-12-12
- **Decisores:** Aron Cachicatari (Tech Lead), Johan Mamani (Product Owner)

## Contexto y Problema

El sistema atiende simultáneamente dos perfiles de cliente interno: administración web en navegador (SPA) y terminales de mostrador (POS con capacidad offline), además de requerir protección estricta contra ataques de fuerza bruta y enumeración de usuarios.

## Decisión

1. **Estrategia dual:** Soportar `client_mode = spa_cookie` (sesión `HttpOnly`, `SameSite=Lax` + CSRF) y `client_mode = pos_token` (Bearer Personal Access Token firmado HMAC-SHA256 con vigencia máxima de 8 horas).
2. **Bloqueo al 3.er fallo (`RF-06`):** Ante credenciales erróneas de una cuenta activa:
   - Fallos 1 y 2: incrementan `intentos_fallidos` y responden `HTTP 401`.
   - Fallo 3 consecutivo: fijan `intentos_fallidos = 3` y `bloqueado = 1` de forma atómica y responden `HTTP 403`.
3. **Mensajes genéricos (`RNF-07`):** Cuando un usuario no existe o su clave falla en los intentos 1–2, el mensaje es idéntico (`"Credenciales inválidas."`) para impedir enumeración.
4. **Higiene de logs:** El campo `password` y la cabecera `Authorization` se redactan automáticamente como `[REDACTED]`.

## Consecuencias

- Se cubren `CP-01..06` y `OWASP API2` sin comprometer la operación del terminal POS ni exponer secretos en logs.
