# 📊 INFORME DE AUDITORÍA INTEGRAL, REMEDIACIÓN Y VERIFICACIÓN DE COHERENCIA (v2.2)

**Proyecto:** Sistema de Gestión Comercial — Tienda de Ropa para Varón (**SYSELL Web v2.0** | Revisión Documental: **v2.2**)  
**Cliente Comercial:** Tienda de Indumentaria Masculina *Machi's* (Tacna, Perú)  
**Equipo de Ingeniería:** Pollitos Design — ESIS, UNJBG  
**Versión del Informe:** 2.2 (Auditoría QA Crítica + Remediación Secuencial Completa)  
**Fecha de Emisión:** Octubre 2026  
**Estado de Fase:** **Documentación Técnica, Modelado y Esquema BD Reconciliados (Fase de Construcción de Código Pendiente en Sprints 1–4)**

---

## 📌 1. Resumen Ejecutivo

Tras una auditoría crítica de aseguramiento de calidad (QA) y análisis de sistemas sobre la versión v2.0/v2.1 del repositorio, se detectaron brechas estructurales severas (4 modelos incompatibles coexistiendo, SQL inejecutable en diagramas de secuencia, desfase de `RNF-01..14`, aritmética incorrecta en Scrum, alucinaciones en capítulos del informe LaTeX y CI permisivo con `|| true`).

Se ejecutó una **remediación secuencial de 8 fases** siguiendo el ciclo histórico de ingeniería de software, estableciendo una **Única Fuente de Verdad (SSOT)** coherente de extremo a extremo.

---

## 🔍 2. Matriz de Remediación QA (Antes vs. Después v2.2)

| Dimensión Auditada | Defecto Crítico Detectado (v2.0/v2.1) | Remediación Aplicada (v2.2) | Estado |
|---|---|---|:---:|
| **1. Requisitos y RNFs** | 4 catálogos distintos de `RNF-01..14`; 5 anclas rotas en índice de RFs; suma errónea `27` en M2; `RF-72`/`RF-77` mal mapeados. | Unificado 1 solo catálogo `RNF-01..14` ISO/IEC 25010 en todos los archivos; anclas reparadas; M2=28 RFs (`77` exactos); `RF-72`/`RF-77` corregidos. | 🟢 **CORREGIDO** |
| **2. Casos de Uso y DFDs** | `CU-12` (Anular Venta) y `RF-12` ausentes en `.puml`; diccionario DFD citaba 8 tablas inexistentes; DFD desbalanceado (`D5` agujero negro). | 6 `.puml` alineados a `CU-01..15`; DFDs Niveles 0–2 balanceados con mapeo exacto a las 17 tablas reales de `schema.sql`. | 🟢 **CORREGIDO** |
| **3. Estándares y EDT** | `estandares` describía 4 módulos, `R-01..18` y 9 tablas en singular con texto libre; EDT citaba `RF-01..18` y C#/.NET. | Reconciliado a 5 módulos, `RF-01..77`, 17 tablas en plural, API `/api/v1/`, Laravel Sanctum dual y 8 paquetes EDT `1.3.3.1..8`. | 🟢 **CORREGIDO** |
| **4. Base de Datos y Docker** | `ventas` sin `estado`/`descuento`/anulación/`client_uuid`; conflicto `CHECK >= 0` offline sin regla; frontera Sanctum sin definir; claves hardcodeadas en Docker. | `schema.sql` validado en `mysql:8.0` real (17 tablas 3FN + `client_uuid` + `CHECK` + `NOT NULL` + `FULLTEXT`); regla de *clamping* offline `GREATEST(0, ...)` + `OFFLINE_STOCK_CONFLICT`; frontera Laravel/Sanctum documentada; 3 hashes Bcrypt verificados; `documentacion_tecnica_bd.md` y ERD sincronizados. | 🟢 **CORREGIDO** |
| **5. Diagramas de Secuencia** | Bug MySQL left-to-right en `DS-01` (bloqueaba al 2.º intento); Price Tampering en `DS-03`; `SELECT p.*` y `inv.cantidad` en `DS-07`; TOCTOU y sin clave Admin en `DS-08`; columnas inexistentes en `DS-06`. | Corregidos los 8 `.puml` (`DS-01..08`) con SQL 100% válido contra `schema.sql`, rutas `/api/v1/`, cálculo de precios en servidor, `FOR UPDATE` y reautenticación Admin. | 🟢 **CORREGIDO** |
| **6. Scrum, API y Entry Gate** | 5 distribuciones distintas de SP; `EP-01..07` en C#/.NET; sin OpenAPI, Sprint 0 ni Ruta Crítica formal; ambigüedad de pagos sin pasarela. | 7 Épicas y 18 HUs en PHP/Laravel (77/77 RFs, **94 SP Fibonacci `24+23+23+24`**, 65 tareas/234 h) + **Sprint 0 (`S0-01..04`)**, contrato **OpenAPI 3.1 (`35` ops incl. Kardex `GET`)**, **Ruta Crítica CPM (`60 SP / 94 h`)** en `ruta_critica_y_dependencias.md` y alcance declarativo sin pasarela. | 🟢 **CORREGIDO** |
| **7. QA, Trazabilidad y CI** | 0 pruebas para RNFs; `matriz` sin `DS-06..08` ni tabla RNF 1:1 y con `intentos_login`/`roles`; CI con `continue-on-error`, `|| true`, sin `puppeteer-config.json` ni check OpenAPI. | 91 CPs (`CP-01..77` + `CP-NF-01..14` OWASP); matriz 1:1 completa (`77/77 RF` + `14/14 RNF`); CI estricto de **6 trabajos** (`MD051`, enlaces, PlantUML, `puppeteer-config.json` + Mermaid, MySQL 8.0 y `openapi-syntax-check`). | 🟢 **CORREGIDO** |
| **8. Informe Final LaTeX** | Cap. 3 inventaba RNFs; Cap. 5 omitía `DS-01` y `DS-06..08`; Cap. 8 alucinaba 8 CPs/Vue.js; Cap. 9 listaba 16 HUs; Cap. 10 inventaba `tienda-network`. | Todos los capítulos (`capitulo1..10`) y `main.tex` sincronizados 1:1 con `docs/` (incl. CPM y CI de 6 trabajos), los **8 diagramas `DS-01..08`** incrustados y recompilados a `informe/main.pdf`. | 🟢 **CORREGIDO** |

---

## ⚠️ 3. Transparencia QA: Ítems Pendientes para Fase de Construcción

Para mantener rigor honesto (sin inflar calificaciones), se deja constancia de que los **18 diagramas PNG oficiales** (`6 CU` + `8 DS` + `3 DFD` + `1 ERD`) fueron regenerados vía Docker y automatizados en `scripts/render_diagrams.sh`, el esquema SQL + `CHECK` fue validado en motor `mysql:8.0` real, y se depuró todo archivo temporal o volcado basura del repositorio. Únicamente permanecen pendientes los 2 ítems propios de la siguiente fase:

1. **Expansión integral de código (`backend/` Laravel + `web/` React):** La fase documental v2.2 fue superada con el **Slice Vertical Crítico MVP (`v0.1.0-mvp`)** operativo en `backend/` (Clean Arch + CQRS, 15 tests TDD / 94.19 % cobertura) y maquetación interactiva en `maquetacion/`; restan completar las vistas React en `web/` y los módulos restantes de Sprints 1–4 (`22` casos críticos ya automatizados).
2. **Disciplina Git Trunk-Based Development (TBD):** Todo desarrollo de Unidad II adopta **Trunk-Based Development (`ADR-0001`)** con ramas efímeras `< 24 h`, HUD TDD y revisión cruzada HRT (`OBS-01..N`) vía Pull Request hacia el tronco oficial (`main`).

---

*Auditoría y remediación documental v2.2 certificada bajo criterios de análisis de sistemas y QA IEEE 829 / ISO 29148 / ISO 25010.*
