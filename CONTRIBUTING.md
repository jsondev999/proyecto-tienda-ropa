# Guía de Contribución — SYSELL Web v2.0 (*Machi's*)

¡Gracias por contribuir al repositorio oficial de **SYSELL Web v2.0** (Equipo **Pollitos Design**, ESIS — UNJBG)! Este documento detalla las reglas obligatorias de flujo Git, desarrollo guiado por pruebas (TDD), revisión cruzada (HRT) y criterios de calidad para integrar cambios.

---

## 1. Flujo de Ramas: Trunk-Based Development (TBD)

De acuerdo con [`docs/adr/0001-trunk-based-development.md`](docs/adr/0001-trunk-based-development.md):

1. **`main`** es el **tronco único protegido** y siempre debe mantenerse desplegable y con CI en verde. Está **estrictamente prohibido** hacer `git push` directo a `main`.
2. Todo desarrollo o corrección nace desde `main` en **ramas efímeras de vida corta (< 24 h)**:
   - `feature/<modulo>-<descripcion>` (ej. `feature/pos-registro-venta`)
   - `fix/<descripcion>` (ej. `fix/auth-bloqueo-tercer-fallo`)
3. La integración a `main` se realiza exclusivamente mediante **Pull Request** con plantilla completada, revisión cruzada aprobada (`LGTM`) y todos los checks de CI en verde.

---

## 2. Convención Semántica de Commits (Conventional Commits en Español)

Todos los commits deben ser atómicos y seguir la estructura:

```text
<tipo>(<alcance>): <descripción breve en imperativo y minúsculas>

[cuerpo opcional explicando el porqué]

Closes #<id-issue>
```

- **Tipos permitidos:** `feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `ci`, `style`.
- **Alcances recomendados:** `auth`, `usuarios`, `catalogos`, `inventario`, `kardex`, `ventas`, `pos`, `offline`, `reportes`, `auditoria`, `catalogo-web`, `bd`, `api`, `ui`, `infra`, `gobernanza`, `qa`.

---

## 3. Ciclo Obligatorio de Desarrollo TDD

Ninguna regla crítica de negocio se implementa sin pruebas previas:

1. **RED:** Escribir la prueba unitaria o de contrato con estructura **AAA (*Arrange – Act – Assert*)** usando **Fakes/Stubs en memoria** y comprobar que falla.
2. **GREEN:** Implementar el código mínimo en Domain/Application/Presentation para hacer pasar la prueba.
3. **REFACTOR:** Limpiar duplicación y validar invariantes sin romper pruebas ni bajar la cobertura.
4. **Umbral bloqueante:** La cobertura de líneas en `backend/` debe mantenerse en **≥ 80.0 %** (`phpdbg -qrr backend/bin/run-coverage.php` en local o `pcov` en CI).

---

## 4. Protocolo de Code Review Cruzado (HRT)

Todo Pull Request aplica el protocolo **HRT** (*Humildad, Respeto, Confianza*) documentado en [`docs/code_review_matriz_hrt.md`](docs/code_review_matriz_hrt.md):

- Etiquetas obligatorias: `[Bloqueante]` (`P0`/`P1`), `[Importante]` (`P2`), `[Nit]` (`P3`) y `[Pregunta]`.
- Los hallazgos `[Bloqueante]` e `[Importante]` se registran en la tabla `OBS-01..N` y se corrigen mediante TDD antes de recibir **`LGTM`**.

---

## 5. Verificación Local antes de Abrir un Pull Request

Antes de subir tu rama, ejecuta en local:

```bash
# 1. Validar contrato OpenAPI 3.1.0 sin errores
npx --no-install redocly lint docs/api/openapi.yaml

# 2. Validar Markdown y enlaces
npx --no-install markdownlint-cli2 --config ".markdownlint-cli2.jsonc" "docs/**/*.md" "!docs/legacy_v1.0/**" "*.md"

# 3. Ejecutar suite TDD + cobertura >= 80%
phpdbg -qrr backend/bin/run-coverage.php backend/coverage.xml

# 4. Ejecutar verificador integral de Unidad II (meta: 100/100)
python3 scripts/verify_unidad2.py
```
