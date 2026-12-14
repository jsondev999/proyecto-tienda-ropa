# Sistema de Gestión — Tienda de Ropa para Varón (SYSELL Web v2.0 — Doc. v2.2)

> **Denominación Formal:** **SYSELL Web**  
> **Cliente Comercial:** Tienda de indumentaria masculina *Machi's* (Tacna, Perú — 2 locales físicos).  
> **Equipo de Ingeniería:** Pollitos Design — Escuela Profesional de Ingeniería en Informática y Sistemas (ESIS), UNJBG  
> **Metodología:** Enfoque Híbrido RUP + Scrum (Clean Architecture + CQRS)  
> **Estado del Repositorio:** **Especificación v2.2 Certificada + Slice Vertical Crítico MVP Operativo (`v0.1.0-mvp`)** *(Incluye API PHP 8.2+ Clean Architecture + CQRS framework-agnostic en [`backend/`](backend/), 15 pruebas TDD con 94.19 % cobertura, OpenAPI 3.1.0 certificado y maquetación interactiva [`maquetacion/`](maquetacion/); expansión completa Sprints 1–4 planificada en `backend/` Laravel 11 y `web/` React)*.

## 👥 Equipo de Desarrollo — Pollitos Design

| Integrante | Rol Oficial | Responsabilidades Clave |
|---|---|---|
| Johan Anibal Mamani Catacora | 🎯 Product Owner / Jefe de Proyecto (PM / PO) | Gestión del alcance, priorización del backlog, interlocución con *Machi's* y aprobación final (`A`). |
| Aron Rene Cachicatari Quito | 🛡️ Líder Técnico (Tech Lead) / Desarrollador Full-Stack | Clean Architecture + CQRS, API Laravel, React/TS, modelo MySQL 8.0, Code Review técnico (`A / R`) y DevOps Docker. |
| Luis Fernando Condori Caljaro | 🎨 Analista Funcional / Diseñador UI/UX | Levantamiento de requisitos, modelado UML/DFD, prototipado responsive y experiencia POS. |
| Giorgini Disalvatore Pacci Perez | 🧪 Analista QA (QA Lead) / Scrum Master | Ceremonias Scrum, remoción de impedimentos, suite IEEE 829, TDD/E2E y verificación estricta DoR/DoD. |

---

## 📌 Contexto del Proyecto y Evolución (v1.0 ➔ v2.2)

Este repositorio representa la especificación formal **v2.2** del sistema. La versión preliminar heredada (**v1.0**) presentaba requisitos empíricos ambiguos, ausencia de catálogos maestros cerrados, confusión tributaria con SUNAT y carencia de modelado UML y pruebas formales.

| Dimensión | Versión 1.0 (Legado) | Versión 2.2 (Actual Reconciliada) |
|---|---|---|
| **Requisitos Funcionales** | 72 requisitos empíricos y breves. | **77 RFs oficiales (`RF-01..77`)** en 5 módulos con criterios verificables. |
| **Requisitos No Funcionales** | Genéricos sin métricas. | **14 RNFs (`RNF-01..14`)** estandarizados bajo ISO/IEC 25010. |
| **Integridad de Datos** | Atributos en texto libre. | **Catálogos maestros cerrados (`RF-74`)** y **17 tablas en 3FN** (`database/schema.sql`). |
| **Comprobantes de Venta** | Confusión con boletas/facturas SUNAT. | **Tickets digitales internos sin valor tributario (`RF-76`)**. |
| **Modelado UML y DFD** | Inexistente / desbalanceado. | **15 Casos de Uso**, **DFD Niveles 0–2 balanceados** y **8 Diagramas de Secuencia (`DS-01..08`)**. |
| **Calidad y Gestión Ágil** | Sin pruebas ni Scrum formal. | **91 Casos de Prueba IEEE 829** (`77` funcionales + `14` no funcionales) y **18 HUs (94 SP en 4 Sprints semanales)**. |

> 📁 Antecedentes históricos: [`docs/legacy_v1.0/`](docs/legacy_v1.0/).

---

## 🚀 Módulos Oficiales del Sistema (v2.2)

1. **🔐 M1 — Autenticación y Seguridad (`RF-01..14`, `RF-73`):** Roles `ADMINISTRADOR` y `VENDEDOR`, autenticación dual Laravel Sanctum, bloqueo exacto al 3.er fallo consecutivo (`RF-06`) y reseteo de claves por Administrador (`RF-73`).
2. **📦 M2 — Gestión de Inventario (`RF-15..39`, `RF-74`, `RF-75`, `RF-77`):** Prendas con galería HD (`imagenes_producto`), variantes SKU `[CAT]-[MOD]-[COL]-[TAL]`, catálogos maestros cerrados (`RF-74`), stock multilocal, Kardex con ajustes/transferencias (`RF-20`), filtros combinables (`RF-75`) y alertas de reposición entre locales (`RF-77`).
3. **💳 M3 — Registro y Gestión de Ventas POS (`RF-40..55`, `RF-76`):** Terminal POS con descuentos, pagos mixtos y vuelto, tickets digitales internos sin SUNAT (`RF-76`), anulación supervisada por Admin (`RF-53`) y operación offline en IndexedDB con sincronización por lotes (`RF-54`, `RF-55`).
4. **📊 M4 — Reportes y Análisis Estratégico (`RF-56..66`):** Reportes netos (excluyendo anuladas) por fecha, local, vendedor, categoría y marca, ranking Top 10 / baja rotación, comparativo multilocal y exportación PDF/Excel.
5. **🌐 M5 — Catálogo Digital Web Público (`RF-67..72`):** Vitrina responsiva Mobile-first (`RF-72`) sin registro (`RF-67`), filtros por categoría/talla/color (`RF-68`), fotos HD (`RF-69`), stock físico por tienda (`RF-70`) y difusión por WhatsApp/OpenGraph (`RF-71`).

---

## 📋 Índice de Documentación Oficial

- 📊 [Informe de Auditoría y Coherencia (`INFORME_ANALISIS_Y_MEJORAS.md`)](INFORME_ANALISIS_Y_MEJORAS.md) — Auditoría QA, correcciones v2.2 y brechas residuales.
- 📘 [Guía del Informe Final — Rúbrica ESIS (`docs/guia_informe_final_rubrica_esis.md`)](docs/guia_informe_final_rubrica_esis.md) — Mapeo de 27 criterios y estructura de 10 capítulos.
- 📄 [Necesidades del Negocio (`docs/necesidades_del_negocio.md`)](docs/necesidades_del_negocio.md) — 10 necesidades (`N-01` a `N-10`) y cobertura de 77 RFs.
- 📄 [Requisitos Funcionales (`docs/requisitos_funcionales.md`)](docs/requisitos_funcionales.md) — 77 RFs oficiales v2.2.
- 📄 [Requisitos No Funcionales (`docs/requisitos_no_funcionales.md`)](docs/requisitos_no_funcionales.md) — 14 RNFs ISO/IEC 25010 v2.2.
- 📄 [Estándares de Arquitectura (`docs/estandares_arquitectura/estandares_arquitectura_desarrollo.md`)](docs/estandares_arquitectura/estandares_arquitectura_desarrollo.md) — Clean Architecture, CQRS, API `/api/v1/`, MySQL 3FN y OWASP.
- 📄 [Documentación Técnica de BD (`docs/documentacion_tecnica_bd.md`)](docs/documentacion_tecnica_bd.md) y [ERD Mermaid (`docs/diagrama_entidad_relacion.mmd`)](docs/diagrama_entidad_relacion.mmd) — 17 tablas normalizadas en 3FN.
- 🖼️ [Casos de Uso (`docs/diagramas_casos_de_uso/especificaciones_casos_de_uso.md`)](docs/diagramas_casos_de_uso/especificaciones_casos_de_uso.md) — 15 fichas (`CU-01` a `CU-15`) y fuentes PlantUML.
- 🔄 [Diagramas DFD (`docs/diagramas_dfd/documentacion_dfd.md`)](docs/diagramas_dfd/documentacion_dfd.md) — Niveles 0, 1 y 2 balanceados con almacenes `D1`–`D5` (17 tablas).
- ⚡ [Diagramas de Secuencia (`docs/diagramas_secuencia/README.md`)](docs/diagramas_secuencia/README.md) — 8 flujos técnicos (`DS-01` a `DS-08`) en PlantUML.
- 🧪 [Casos de Prueba (`docs/casos_de_prueba.md`)](docs/casos_de_prueba.md) — 91 casos IEEE 829 (`CP-01..77` + `CP-NF-01..14`).
- 🎯 [Matriz de Trazabilidad (`docs/matriz_de_trazabilidad.md`)](docs/matriz_de_trazabilidad.md) — Trazabilidad integral `N ➔ RF ➔ RNF ➔ CU ➔ DFD ➔ DS/BD ➔ HU/CP`.
- 📖 [Historias de Usuario (`docs/historias_de_usuario/README.md`)](docs/historias_de_usuario/README.md) — 18 HUs en 7 Épicas (`EP-01` a `EP-07`) y 65 tareas técnicas (234 h).
- 📋 [Product Backlog (`docs/product_backlog/product_backlog.md`)](docs/product_backlog/product_backlog.md), [Planificación de Sprints (`docs/sprints/planificacion_sprints.md`)](docs/sprints/planificacion_sprints.md), [Ruta Crítica CPM (`docs/sprints/ruta_critica_y_dependencias.md`)](docs/sprints/ruta_critica_y_dependencias.md) y [Gantt Web Interactivo (`docs/sprints/gantt-ruta-critica.html`)](docs/sprints/gantt-ruta-critica.html) — 94 SP en 4 Sprints semanales (`24 + 23 + 23 + 24`), ruta crítica `60 SP / 94 h` y grafo estricto de dependencias.
- 🎨 [Guía UI/UX y Wireframes (`docs/ui_ux/guia_diseno_y_wireframes.md`)](docs/ui_ux/guia_diseno_y_wireframes.md) y [Maquetación Interactiva Fiel (`maquetacion/index.html`)](maquetacion/index.html) — Design System WCAG 2.1 AA, flujos reales sin simulación y vitrina pública.
- 🏗️ [Análisis y Propuesta EDT/WBS (`docs/analisis_edt/propuesta_edt_optimizada.md`)](docs/analisis_edt/propuesta_edt_optimizada.md) — Cuenta de control `1.3.3` en 8 paquetes.
- 🤝 [Acuerdo de Trabajo (`docs/acuerdos/acuerdo_trabajo_equipo.md`)](docs/acuerdos/acuerdo_trabajo_equipo.md) — Gobernanza RUP + Scrum, Trunk-Based Development (TBD), Protocolo HRT y Matriz RACI.
- 🏛️ [Decisiones Arquitectónicas (`docs/adr/README.md`)](docs/adr/README.md), [Auditoría 12-Factor (`docs/arquitectura_12_factor.md`)](docs/arquitectura_12_factor.md) y [Matriz Code Review HRT (`docs/code_review_matriz_hrt.md`)](docs/code_review_matriz_hrt.md) — Trazabilidad arquitectónica, observabilidad y revisión cruzada.
- ✅ [Rúbrica de Certificación Unidad II (`docs/rubrica_verificacion_unidad2.md`)](docs/rubrica_verificacion_unidad2.md) y Gobernanza GitHub: [`CONTRIBUTING.md`](CONTRIBUTING.md), [`SECURITY.md`](SECURITY.md), [`CODE_OF_CONDUCT.md`](CODE_OF_CONDUCT.md) y [`CHANGELOG.md`](CHANGELOG.md).

---

## 🛠️ Stack Tecnológico Oficial

- **Frontend:** React 18 + TypeScript + Vite + Tailwind CSS (PWA con IndexedDB para modo offline).
- **Backend:** PHP 8.2+ (Slice Vertical MVP implementado con Clean Architecture + CQRS *framework-agnostic*, PDO y tokens HMAC Sanctum-style; adaptable a Laravel 11 + Laravel Sanctum en Sprints 1–4 sin alterar `Domain/` ni `Application/`, contrato REST `/api/v1/` certificado en [`docs/api/openapi.yaml`](docs/api/openapi.yaml)).
- **Base de Datos:** MySQL 8.0 (InnoDB, `utf8mb4_unicode_ci`, 17 tablas de dominio en 3FN; en runtime Laravel gestiona `personal_access_tokens` y migraciones).
- **Alcance Operativo (Sin Pasarela de Pagos):** Sistema interno para el dueño enfocado en el control de mercadería, existencias por local, movimientos de entrada/salida (Kardex) y registro de ventas en mostrador con desglose declarativo de medios de pago (**no procesa pasarelas bancarias ni checkout e-commerce**).
- **Infraestructura / CI:** Docker Compose y GitHub Actions ([`.github/workflows/docs-validation.yml`](.github/workflows/docs-validation.yml)).

---

## 🐳 Inicialización Local de Base de Datos (Docker Compose)

```bash
# 1. Crear archivo de variables de entorno local (no versionado en Git):
cp .env.example .env

# 2. Levantar MySQL 8.0 (aplica schema.sql y seeds.sql automáticamente) y phpMyAdmin:
docker compose up -d

# 3. Abrir phpMyAdmin en http://localhost:8080 usando las credenciales definidas en .env
```
