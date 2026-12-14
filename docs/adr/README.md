# Registros de Decisión de Arquitectura (ADRs) — SYSELL Web v2.0

Este directorio almacena las decisiones arquitectónicas y de proceso clave del proyecto **SYSELL Web v2.0 (*Machi's*)** bajo formato MADR simplificado.

| ID | Título | Estado | Fecha | Impacto Principal |
|---|---|---|---|---|
| [`ADR-0001`](0001-trunk-based-development.md) | Adopción de Trunk-Based Development (TBD) sobre GitFlow | Aceptado | 2026-12-12 | Gobernanza Git, PRs `< 24 h`, CI/CD continuo |
| [`ADR-0002`](0002-clean-architecture-cqrs-php.md) | Clean Architecture (4 capas) + CQRS en PHP 8.2+ para TDD estricto | Aceptado | 2026-12-12 | Desacoplamiento de dominio, Fakes en memoria, cobertura `>= 80%` |
| [`ADR-0003`](0003-autenticacion-sanctum-dual-y-bloqueo-rf06.md) | Autenticación dual Sanctum y bloqueo exacto al 3.er fallo (`RF-06`) | Aceptado | 2026-12-12 | Seguridad OWASP, mensajes genéricos `RNF-07` |
| [`ADR-0004`](0004-sin-pasarela-pagos-y-idempotencia-offline.md) | Registro declarativo sin pasarela bancaria e idempotencia offline `client_uuid` | Aceptado | 2026-12-12 | Alcance POS mostrador, `SELECT ... FOR UPDATE`, HTTP `409 Conflict` |
