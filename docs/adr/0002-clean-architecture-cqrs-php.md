# ADR-0002: Clean Architecture (4 Capas) + CQRS en PHP 8.2+ para TDD Estricto

- **Estado:** Aceptado
- **Fecha:** 2026-12-12
- **Decisores:** Aron Cachicatari (Tech Lead), Giorgini Disalvatore (QA Lead)

## Contexto y Problema

El dominio de SYSELL exige validar reglas críticas (`RF-06` bloqueo exacto al 3.er fallo, `OWASP API3` cálculo de precios en servidor, `SELECT ... FOR UPDATE`, idempotencia por `client_uuid`) bajo un ciclo TDD estricto (`RED → GREEN → REFACTOR`) con cobertura `>= 80%` en milisegundos, sin depender de levantar un daemon MySQL externo para cada prueba unitaria.

## Opciones Consideradas

1. **Controladores acoplados a Eloquent / SQL directo:** Rápido al inicio, pero acopla reglas de negocio a la base de datos e impide probar invariantes en memoria.
2. **Clean Architecture (4 capas concéntricas) + CQRS (`Command`/`Query`/`Handler`):** Elegida porque aísla el Dominio y la Aplicación detrás de interfaces (`*RepositoryInterface`).

## Decisión

Organizar `backend/app/` en cuatro capas estrictas:
- `Domain/`: Entidades, excepciones de dominio y contratos `*RepositoryInterface` (cero dependencias externas).
- `Application/`: Comandos (`LoginCommand`, `RegistrarVentaCommand`), Queries (`ListarCatalogoPublicoQuery`, etc.) y sus Handlers 1:1.
- `Infrastructure/`: Adaptadores concretos `Pdo*Repository` (MySQL 8.0 / SQLite), `BcryptPasswordHasher`, `StructuredJsonLogger` 12-Factor, `SignalHandler` e implementaciones `InMemory*Repository` para TDD rápido.
- `Presentation/Http/`: `Router` delgado, `RequestContext` y `JsonResponse` con `request_id`.

## Consecuencias

- **Positivas:** Las pruebas unitarias corren en milisegundos con Fakes en memoria y alcanzan > 85% de cobertura real verificada con `phpdbg`/PHPUnit, mientras que las pruebas de integración validan SQL y endpoints reales.
- **Portabilidad al Stack Objetivo (Sprints 1–4):** El Slice Vertical MVP en `backend/` se implementa sobre PHP 8.2+ *framework-agnostic* (PSR-4 + PDO + `SanctumStyleTokenIssuer`) manteniendo `Domain/` y `Application/` 100 % desacoplados, listos para acoplarse a adaptadores Laravel 11 / Eloquent / Sanctum cuando se expandan los módulos restantes sin reescribir reglas de negocio.
