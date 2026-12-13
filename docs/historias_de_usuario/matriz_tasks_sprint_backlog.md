# Matriz de Tareas Técnicas y Sprint Backlog — SYSELL Web v2.0 (Doc. v2.2)

**Proyecto:** SYSELL Web — Sistema de Gestión Comercial para Tienda de Ropa para Varón (*Machi's*)  
**Equipo de Desarrollo:** Pollitos Design — ESIS UNJBG (2026)  
**Marco de Trabajo:** Híbrido RUP + Scrum | Clean Architecture + CQRS | PHP 8.2/Laravel + React 18/TS + MySQL 8.0  
**Mapa de Dependencias y Ruta Crítica (CPM):** Ver análisis estricto y olas paralelas en [`ruta_critica_y_dependencias.md`](../sprints/ruta_critica_y_dependencias.md)  
**Roles del Equipo:**
- **Johan Mamani:** Product Owner / Jefe de Proyecto (PM / PO)
- **Luis Condori:** Analista Funcional / Diseñador UI/UX
- **Aron Cachicatari:** Líder Técnico (Tech Lead) / Desarrollador Full-Stack
- **Giorgini Disalvatore:** Analista QA (QA Lead) / Scrum Master

---

## 📌 Resumen Verificado de Planificación por Sprints

| Milestone | Sprint | Enfoque Estratégico | Historias Cubiertas | Story Points | Total Tasks | Carga Horaria |
|:---:|:---:|---|:---:|:---:|:---:|:---:|
| **M0** | **Sprint 0** | Entry Gate: Git, OpenAPI, Wireframes y Scaffolding Docker | *Preparación (0 SP)* | **0 SP** | **4 Prep** | *Pre-sprint (3 d)* |
| **M1** | **Sprint 1** | Cimientos, Seguridad RBAC, Catálogos Maestros y Prendas | `HU-01`, `HU-02`, `HU-03`, `HU-04`, `HU-05` | **24 SP** | **20 Tasks** | **68 h** |
| **M2** | **Sprint 2** | Auditoría Inmutable, Stock Multilocal, Kardex y Alertas | `HU-18`, `HU-06`, `HU-07`, `HU-08` | **23 SP** | **15 Tasks** | **52 h** |
| **M3** | **Sprint 3** | Terminal POS, Pagos Mixtos, Tickets Internos y Anulación | `HU-09`, `HU-10`, `HU-11`, `HU-12` | **23 SP** | **13 Tasks** | **48 h** |
| **M4** | **Sprint 4** | Offline POS, Catálogo Público, Reportes y Cierre DevOps/UAT | `HU-13`, `HU-14`, `HU-15`, `HU-16`, `HU-17` + `1.3.3.8` | **24 SP** | **17 Tasks** | **66 h** |
| **TOTAL** | **S1–S4** | **Ciclo Completo de Construcción (4 Semanas)** | **18 Historias (100% RFs)** | **94 SP** | **65 Tasks** | **234 h** |

---

## ⚙️ SPRINT 0 (Milestone M0): Preparación, Wireframes Base y Entry Gate (3 Días — 0 SP)

> Actividades previas de habilitación técnica (fuera de los 94 SP / 234 h de construcción funcional de Sprints 1–4) para garantizar el *Definition of Ready (DoR)* antes de codificar `HU-01`, alineando **Trunk-Based Development (TBD)**, **OpenAPI 3.1 + Redocly**, **TDD (`>= 80%`)**, **12-Factor Docker** y **Protocolo HRT** (**Slice Vertical MVP Unidad II**).  
> **Estado actual (`v0.1.0-mvp`):** `S0-01`, `S0-02` y `S0-03` **Completados**; `S0-04` y las tareas núcleo del Slice Vertical MVP (`TSK-01.1`, `TSK-01.3`, `TSK-09.2`, `TSK-15.1`) operativas en [`backend/`](../../backend/) con 15 tests TDD (94.19 % cobertura), listas para expansión completa Sprints 1–4.

| Código Prep | Descripción de la Actividad de Entry Gate | Disciplina | Responsable | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|---|---|
| `S0-01` | Consolidar línea base v2.2, adoptar **Trunk-Based Development (TBD)** (`main` protegida, ramas efímeras `< 24 h`), ADRs `0001..0004`, `CONTRIBUTING.md`, `SECURITY.md`, `CODEOWNERS` y plantilla PR (HUD TDD + HRT `OBS-01..N`). | Gobernanza Git / TBD | Aron C. / Giorgini D. | — | Gobernanza completa y CI estricto en verde. |
| `S0-02` | Remediar contrato [`docs/api/openapi.yaml`](../api/openapi.yaml) a OpenAPI 3.1.0 estricto (0 `nullable`, `37 operationId`, `/health/live`, `/health/ready`, `409 Conflict`) y generar `api-reference.html`. | Arquitectura / API | Aron C. | — | `npx --no-install redocly lint docs/api/openapi.yaml` con 0 errores. |
| `S0-03` | Validar wireframes lo-fi/hi-fi y maquetación fiel (`maquetacion/`) de Login, Inventario/Kardex, POS y Catálogo Público. | UI/UX | Luis C. / Johan M. | — | Flujos críticos aprobados por Product Owner antes de Sprint 1. |
| `S0-04` | Inicializar estructura base `backend/` + `web/`, lockfiles (`package-lock.json`, `composer.lock`), `Dockerfile` multi-stage `no-root` (`SIGTERM`) y `docker-compose.yml` con `healthcheck` (sin `:latest`). | DevOps / 12-Factor | Aron C. | `S0-01`, `S0-02` | Contenedores reproducibles sin `:latest` y lockfiles listos. |

---

## 🚀 SPRINT 1 (Milestone M1): Cimientos, Seguridad RBAC y Catálogo de Prendas (24 SP — 20 Tasks — 68 h)

### HU-01: Autenticación Sanctum, Bloqueo al 3er Fallo y Logout (5 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-01.1` | Configurar Clean Architecture + CQRS en `backend/` (`/health/live`, `/health/ready`, logs JSON 12-Factor `stdout` con `request_id` + `[REDACTED]`, `SIGTERM`) y cliente HTTP tipado en `web/`. | Arquitectura / 12-Factor | Aron C. | 4h | `S0-04` | Capas Domain/Application/Infrastructure/Presentation operativas, `RED → GREEN → REFACTOR` y 0 secretos en logs. |
| `TSK-01.2` | Implementar entidad `Usuario`, `UsuarioRepositoryInterface` y migración `usuarios`/`locales`. | Backend — Dominio/BD | Aron C. | 3h | `S0-04` | Esquema 100% alineado a `schema.sql`. |
| `TSK-01.3` | Implementar `LoginCommandHandler` (Bcrypt cost 12, bloqueo exacto al 3er fallo, Sanctum dual) y `LogoutCommand`. | Backend — Aplicación | Aron C. | 4h | `TSK-01.1`, `TSK-01.2` | Bloqueo verificado exactamente en el 3er intento (`DS-01`). |
| `TSK-01.4` | Diseñar e implementar `LoginView.tsx` responsive y cliente HTTP con soporte Cookie/Bearer. | Frontend — UI/UX | Luis C. | 4h | `TSK-01.1`, `S0-03` | Enmascaramiento, validación obligatoria y mensajes genéricos. |
| `TSK-01.5` | Pruebas PHPUnit + Feature de `CP-01` a `CP-06` y `CP-09` (incl. bloqueo al 3er intento). | QA & Pruebas | Giorgini D. | 3h | `TSK-01.3`, `TSK-01.4` | Suite 100% verde. |

### HU-02: Control RBAC y Administración Centralizada de Usuarios (5 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-02.1` | Implementar middleware `CheckRole` y guardias de aislamiento por `local_id` (`RF-08`). | Backend — Presentación | Aron C. | 3h | `TSK-01.3` | Rechaza bypass RBAC con `HTTP 403 Forbidden`. |
| `TSK-02.2` | Implementar CRUD de usuarios, desactivación lógica, desbloqueo y reseteo de clave (`/api/v1/usuarios/*`). | Backend — Aplicación | Aron C. | 4h | `TSK-02.1` | Valida unicidad `username`/`documento_identidad` y revoca tokens. |
| `TSK-02.3` | Diseñar y construir `GestionUsuariosView.tsx` con filtros por local y rol. | Frontend — UI/UX | Luis C. | 4h | `TSK-01.4`, `S0-03` | Acciones de editar, desactivar, desbloquear y resetear operativas. |
| `TSK-02.4` | Pruebas de seguridad RBAC y casos `CP-07`, `CP-08`, `CP-10..14`, `CP-73`. | QA & Seguridad | Giorgini D. | 3h | `TSK-01.5`, `TSK-02.2`, `TSK-02.3` | Cero brechas de escalamiento de privilegios. |

### HU-03: Gestión de Catálogos Maestros Cerrados (3 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-03.1` | Implementar migraciones y repositorios para `categorias`, `marcas`, `tallas`, `colores`, `metodos_pago`. | Backend — BD/Infra | Aron C. | 3h | `TSK-01.2` | `UNIQUE(nombre)` y `ON DELETE RESTRICT` verificados. |
| `TSK-03.2` | Crear endpoints `/api/v1/catalogos/{tipo}` y `GET /api/v1/locales` con validación HEX y bloqueo de borrado en uso (`RF-28`). | Backend — Aplicación | Aron C. | 4h | `TSK-03.1`, `TSK-02.1` | Rechaza duplicados e impide borrar categorías con prendas. |
| `TSK-03.3` | Maquetar módulo de Catálogos Maestros en React con selector cromático HEX. | Frontend — UI/UX | Luis C. | 3h | `TSK-01.4`, `S0-03` | Pestañas limpias para los 4 catálogos de prendas. |
| `TSK-03.4` | Pruebas de integración `CP-26` a `CP-34` y `CP-74`. | QA & Pruebas | Giorgini D. | 2h | `TSK-02.4`, `TSK-03.2`, `TSK-03.3` | Validación `200`/`201`/`409`/`422`. |

### HU-04: Registro de Prendas, Fotos HD, Variantes SKU y Stock Inicial (8 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-04.1` | Crear migraciones `productos` (con `FULLTEXT`), `imagenes_producto`, `variantes_producto` e `inventario`. | Backend — BD | Aron C. | 3h | `TSK-03.1` | `uk_producto_talla_color` y `uk_local_variante` aplicados. |
| `TSK-04.2` | Implementar `RegistrarProductoConVariantesHandler` (`DS-02`), generador SKU `[CAT]-[MOD]-[COL]-[TAL]` y baja protegida (`RF-17`). | Backend — Aplicación | Aron C. | 5h | `TSK-04.1`, `TSK-03.2` | Alta atómica en 4 tablas + carga de galería HD. |
| `TSK-04.3` | Construir `ProductoFormView.tsx` con selectores cerrados (`RF-74`), galería HD y matriz tallas/colores/stock inicial. | Frontend — UI/UX | Luis C. | 5h | `TSK-03.3` | Cero campos de texto libre para atributos maestros. |
| `TSK-04.4` | Pruebas funcionales `CP-15`, `CP-17`, `CP-19` y validación funcional con PO. | QA / PO | Giorgini D. | 3h | `TSK-03.4`, `TSK-04.2`, `TSK-04.3` | Stock inicial por local y borrado lógico/físico verificados. |

### HU-05: Edición de Prendas, Precios y Filtro por Rango Tarifario (3 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-05.1` | Implementar `ActualizarProductoCommand` preservando SKU y validando `precio_venta > precio_compra`. | Backend — Aplicación | Aron C. | 3h | `TSK-04.2` | Cambio reflejado de inmediato en POS y catálogo web. |
| `TSK-05.2` | Implementar modal de edición de prenda y control de filtro por rango de precios (`RF-39`). | Frontend — UI/UX | Luis C. | 3h | `TSK-04.3` | Filtro `precio_min`/`precio_max` operativo. |
| `TSK-05.3` | Ejecutar pruebas `CP-16`, `CP-39` y revisión Sprint Review 1 (Cierre Milestone M1) con PO. | QA / PO | Johan M. | 2h | `TSK-04.4`, `TSK-05.1`, `TSK-05.2` | Incremento Sprint 1 aceptado por PO. |

---

## 📦 SPRINT 2 (Milestone M2): Auditoría Inmutable, Stock Multilocal, Kardex y Alertas (23 SP — 15 Tasks — 52 h)

### HU-18: Bitácora Inmutable de Auditoría y Trazabilidad Forense (5 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-18.1` | Crear migración `auditoria` (`INSERT ONLY`) y servicio transversal `AuditoriaService`. | Backend — Infra/BD | Aron C. | 3h | `TSK-05.3` | Registra `usuario_id`, `accion`, `entidad`, `entidad_id`, `detalle_json`, `ip_origen`. |
| `TSK-18.2` | Integrar suscriptores de auditoría en comandos de Auth, Usuarios, Productos, Inventario y Ventas. | Backend — Aplicación | Aron C. | 4h | `TSK-18.1` | 100% de mutaciones críticas auditadas automáticamente. |
| `TSK-18.3` | Diseñar y maquetar visor `AuditoriaView.tsx` con filtros y diff JSON (Solo Admin). | Frontend — UI/UX | Luis C. | 3h | `TSK-05.3` | Tabla de solo lectura sin acciones de edición/borrado. |
| `TSK-18.4` | Validar inmutabilidad (`CP-NF-04`) y ausencia de endpoints mutadores. | QA & Seguridad | Giorgini D. | 2h | `TSK-18.2`, `TSK-18.3` | `PUT`/`DELETE` rechazados con `405`/`403`. |

### HU-06: Consulta Multilocal, Búsqueda Predictiva y Filtros Combinables (5 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-06.1` | Implementar `BuscarInventarioQuery` con intersección `AND`, `FULLTEXT` y desglose Local 1 / Local 2. | Backend — Aplicación | Aron C. | 3h | `TSK-05.3` | Respuesta `< 1 s` verificada con índices. |
| `TSK-06.2` | Exponer endpoint `GET /api/v1/inventario` con paginación y filtros dinámicos (`RF-75`). | Backend — Presentación | Aron C. | 4h | `TSK-06.1` | Soporta SKU, código de barras, categoría, talla, color, marca y local. |
| `TSK-06.3` | Maquetar vista de inventario multilocal con buscador en tiempo real y semáforo visual. | Frontend — UI/UX | Luis C. | 4h | `TSK-05.3` | Columnas diferenciadas Local 1 y Local 2 en tabla responsive. |
| `TSK-06.4` | Pruebas `CP-18`, `CP-22`, `CP-35` a `CP-38`, `CP-75`. | QA & Pruebas | Giorgini D. | 3h | `TSK-06.2`, `TSK-06.3` | Latencia y exactitud de filtros certificadas. |

### HU-07: Kardex de Ajustes, Ingresos por Compra y Transferencias (8 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-07.1` | Crear migración `ajustes_inventario` con 6 tipos ENUM, `stock_anterior` y `stock_resultante`. | Backend — BD | Aron C. | 3h | `TSK-18.1` | Restricciones FK y `CHECK (stock_actual >= 0)` activas. |
| `TSK-07.2` | Implementar `RegistrarAjusteStockHandler`, `TransferirStockEntreLocalesHandler` (`FOR UPDATE`, `DS-04`) y `ListarKardexQuery` (`GET / POST /api/v1/inventario/ajustes`). | Backend — Aplicación | Aron C. | 5h | `TSK-07.1`, `TSK-18.2`, `TSK-06.2` | Transacción atómica; consulta cronológica paginada; motivo obligatorio ≥ 10 caracteres. |
| `TSK-07.3` | Construir `InventarioAjusteModal.tsx` y visor cronológico de Kardex (Solo Admin). | Frontend — UI/UX | Luis C. | 4h | `TSK-06.3` | Soporta ingreso, merma, corrección, traslado entre locales y lectura histórica. |
| `TSK-07.4` | Pruebas `CP-20`, concurrencia y bloqueo de stock negativo. | QA & Pruebas | Giorgini D. | 3h | `TSK-06.4`, `TSK-18.4`, `TSK-07.2`, `TSK-07.3` | Cero descuadres entre `inventario` y `ajustes_inventario`. |

### HU-08: Umbrales Mínimos, Alertas Críticas y Reposición Multilocal (5 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-08.1` | Implementar actualización de `stock_minimo` y query de sugerencia de traslado entre locales (`GET /api/v1/inventario/alertas`, `RF-77`). | Backend — Aplicación | Aron C. | 4h | `TSK-06.2` | Detecta déficit en Local A con excedente en Local B. |
| `TSK-08.2` | Construir panel de alertas críticas y filtro "Artículos por reponer" en Dashboard Admin. | Frontend — UI/UX | Luis C. | 4h | `TSK-06.3` | Distintivo naranja (bajo) y rojo (stock = 0). |
| `TSK-08.3` | Pruebas `CP-23`, `CP-24`, `CP-25`, `CP-77` y Sprint Review 2 (Cierre Milestone M2) con PO. | QA / PO | Johan M. | 3h | `TSK-07.4`, `TSK-08.1`, `TSK-08.2` | Incremento Sprint 2 aceptado por PO. |

---

## 💳 SPRINT 3 (Milestone M3): Terminal POS, Pagos Mixtos, Tickets Internos y Anulación (23 SP — 13 Tasks — 48 h)

### HU-09: Terminal de Venta Rápida, Carrito, Descuentos y Descuento ACID (8 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-09.1` | Crear migraciones `ventas` (con `client_uuid`, `descuento`, `estado`, anulación), `detalle_ventas` y `pagos_venta`. | Backend — BD | Aron C. | 3h | `TSK-08.3` | 100% sincronizado con `schema.sql`. |
| `TSK-09.2` | Implementar `RegistrarVentaHandler` con `SELECT ... FOR UPDATE` y cálculo de precios desde BD (`DS-03`). | Backend — Aplicación | Aron C. | 5h | `TSK-09.1` | Mitiga OWASP API3 (Price Tampering) y condiciones de carrera. |
| `TSK-09.3` | Diseñar y construir `TerminalPosView.tsx` con escaneo SKU/barras, descuentos y atajos táctiles. | Frontend — UI/UX | Luis C. | 5h | `TSK-08.3` | Venta ágil en menos de 1 minuto (`RNF-05`). |
| `TSK-09.4` | Pruebas de concurrencia POS y casos `CP-21`, `CP-40` a `CP-44`, `CP-47`. | QA & Pruebas | Giorgini D. | 4h | `TSK-09.2`, `TSK-09.3` | Pruebas paralelas confirman cero stock negativo. |

### HU-10: Liquidación Multitendencia de Medios de Pago Mixtos y Vuelto (5 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-10.1` | Implementar validación declarativa de pagos combinados y persistencia de `monto_recibido` y `vuelto`. | Backend — Dominio | Aron C. | 3h | `TSK-09.2` | Rechaza descuadres con `HTTP 422`; sin pasarela bancaria online. |
| `TSK-10.2` | Construir modal de cobro mixto (Efectivo, Yape, Plin, Tarjetas) con cálculo de vuelto destacado. | Frontend — UI/UX | Luis C. | 4h | `TSK-09.3` | Soporta 2+ medios declarativos y código de operación. |
| `TSK-10.3` | Pruebas aritméticas de cobro mixto y vuelto (`CP-45`, `CP-46`). | QA & Pruebas | Giorgini D. | 3h | `TSK-09.4`, `TSK-10.1`, `TSK-10.2` | Precisión exacta a 2 decimales verificada. |

### HU-11: Emisión, Impresión Térmica/PDF y Envío de Tickets Internos (5 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-11.1` | Implementar `TicketGeneratorService` (correlativo `TICK-L{local}-XXXXXX`, DomPDF 80mm/58mm, sin SUNAT). | Backend — Infra | Aron C. | 4h | `TSK-10.1` | Incluye leyenda obligatoria `RF-76`. |
| `TSK-11.2` | Construir modal post-venta de vista previa, impresión, descarga PDF y enlace WhatsApp/correo. | Frontend — UI/UX | Luis C. | 4h | `TSK-10.2` | Flujo completo sin recargar la terminal POS. |
| `TSK-11.3` | Verificar formato térmico/PDF y leyenda legal (`CP-48` a `CP-50`, `CP-76`). | QA & Pruebas | Giorgini D. | 2h | `TSK-10.3`, `TSK-11.1`, `TSK-11.2` | Cero campos tributarios SUNAT presentes. |

### HU-12: Historial de Ventas y Anulación Supervisada por Administrador (5 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-12.1` | Implementar `ListarHistorialVentasQuery` (aislado por local en Vendedor) y `AnularVentaHandler` (`DS-08`). | Backend — Aplicación | Aron C. | 4h | `TSK-11.1` | Reautentica clave Admin, usa `FOR UPDATE`, asienta `ANULACION_VENTA` y `auditoria`. |
| `TSK-12.2` | Maquetar `HistorialVentasView.tsx` y modal de anulación con motivo y confirmación de contraseña. | Frontend — UI/UX | Luis C. | 4h | `TSK-11.2` | Muestra distintivo `COMPLETADA` / `ANULADA`. |
| `TSK-12.3` | Pruebas de anulación, TOCTOU, IDOR y Sprint Review 3 (Cierre Milestone M3) con PO. | QA / PO | Johan M. | 3h | `TSK-11.3`, `TSK-12.1`, `TSK-12.2` | Incremento Sprint 3 aceptado por PO. |

---

## 📊 SPRINT 4 (Milestone M4): Offline POS, Catálogo Público, Analítica y Cierre (24 SP — 17 Tasks — 66 h)

### HU-13: Operación de Ventas POS en Modo Offline (5 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-13.1` | Configurar Vite PWA Service Worker y almacén IndexedDB (`offlineSalesStore.ts` con `client_uuid`). | Frontend — Infra | Aron C. | 4h | `TSK-12.3` | Caché local de catálogo del día operativo sin red. |
| `TSK-13.2` | Implementar indicador de conectividad, ticket provisional offline (`OFF-`) y persistencia de cola. | Frontend — UI/UX | Luis C. | 4h | `TSK-13.1` | Soporta ≥ 50 ventas locales ante corte de red (`RNF-09`). |
| `TSK-13.3` | Pruebas de simulación de desconexión y recarga (`CP-54`, `CP-NF-09`). | QA & Pruebas | Giorgini D. | 3h | `TSK-13.2` | Cero pérdida de ventas en modo desconectado. |

### HU-14: Sincronización Automática por Lotes y Conflictos (3 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-14.1` | Implementar `SincronizarVentasOfflineHandler` idempotente (`POST /api/v1/ventas/sincronizar-lote`, `client_uuid`, clamping `GREATEST(0, ...)`). | Backend — Aplicación | Aron C. | 4h | `TSK-13.2` | Asigna correlativos definitivos y alerta `OFFLINE_STOCK_CONFLICT` en `auditoria`. |
| `TSK-14.2` | Pruebas de reconexión, reintentos sin duplicados y conflicto de stock (`CP-55`, `CP-NF-10`). | QA & Pruebas | Giorgini D. | 3h | `TSK-13.3`, `TSK-14.1` | Idempotencia verificada al 100%. |

### HU-15: Catálogo Digital Público Responsivo, Filtros y Galería HD (5 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-15.1` | Implementar endpoints públicos `/api/v1/catalogo/*` (`DS-07`) excluyendo `precio_compra`. | Backend — Aplicación | Aron C. | 4h | `TSK-12.3` | Sin middleware Auth; consulta `imagenes_producto` y `FULLTEXT`. |
| `TSK-15.2` | Construir vitrina pública `CatalogoPublicoView.tsx` Mobile-first (`360 px+`) con galería HD y filtros. | Frontend — UI/UX | Luis C. | 5h | `TSK-12.3` | LCP `< 2.5 s`, sin desbordamientos en móvil/tablet/PC. |
| `TSK-15.3` | Pruebas multi-navegador y seguridad de proyección pública (`CP-67` a `CP-69`, `CP-72`). | QA & Pruebas | Giorgini D. | 3h | `TSK-15.1`, `TSK-15.2` | Verificado que `precio_compra` nunca viaja en JSON. |

### HU-16: Disponibilidad Física por Tienda, Mapa y Compartir WhatsApp (3 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-16.1` | Implementar vista de disponibilidad por Local 1 / Local 2, mapa con coordenadas y botón WhatsApp/OpenGraph. | Frontend — UI/UX | Luis C. | 3h | `TSK-15.2` | Etiqueta `"Temporalmente Agotado"` si stock total = 0. |
| `TSK-16.2` | Validar `CP-70` y `CP-71` en dispositivos móviles reales/emulados. | QA & Pruebas | Giorgini D. | 3h | `TSK-15.3`, `TSK-16.1` | Enlace compartido muestra imagen y precio correctamente. |

### HU-17: Tablero Gerencial, Comparativo Locales, Rankings y Exportación PDF/Excel (8 SP)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-17.1` | Implementar `ConsultarReporteVentasHandler` (`estado = 'COMPLETADA'`), rankings y presets (`reportes_configuracion`). | Backend — Aplicación | Aron C. | 4h | `TSK-12.3` | Excluye ventas anuladas; respuesta `< 5 s` (`DS-05`). |
| `TSK-17.2` | Implementar exportadores `DomPDF` y `PhpSpreadsheet` (`.xlsx`) y endpoints `/api/v1/reportes/*`. | Backend — Infra | Aron C. | 5h | `TSK-17.1` | Archivos con membrete de *Machi's* y celdas numéricas limpias. |
| `TSK-17.3` | Construir `ReportesDashboardView.tsx` con gráficos comparativos Local 1 vs. Local 2 (Recharts/Chart.js). | Frontend — UI/UX | Luis C. | 4h | `TSK-12.3` | Filtros por fecha, local, vendedor, categoría y marca operativos. |
| `TSK-17.4` | Validación matemática de ingresos/ganancias y pruebas `CP-56` a `CP-66`. | QA & Pruebas | Giorgini D. | 3h | `TSK-17.2`, `TSK-17.3` | Cuadre exacto al centavo contra tickets completados. |

### Cierre Transversal: Hardening, Docker y UAT (Paquete EDT `1.3.3.8`)
| Código Task | Descripción de la Tarea Técnica | Capa / Disciplina | Responsable | Est. | Depende de (Blocked By) | DoD Específico |
|---|---|---|---|:---:|---|---|
| `TSK-DP.1` | Consolidar Dockerfiles multi-stage `no-root` (PHP/Nginx/Node), pipeline GHCR (`publish-image.yml` por SHA+digest en `main`), Matriz 12-Factor y restauración de backup diario (`RNF-01`). | DevOps / GHCR | Aron C. | 4h | `TSK-14.2`, `TSK-16.2`, `TSK-17.4` | Despliegue reproducible sin `:latest`, imagen publicada en GHCR y backup verificado. |
| `TSK-DP.2` | Ejecutar suite completa Playwright E2E + OWASP (SQLi, XSS, IDOR) en staging. | QA & Seguridad | Giorgini D. | 4h | `TSK-DP.1` | 0 defectos Bloqueantes o Altos abiertos. |
| `TSK-DP.3` | Conducir sesión formal UAT con *Machi's*, manual de usuario y firma de aceptación (Cierre Milestone M4 / `v2.0.0-release`). | PO & Gestión | Johan M. | 6h | `TSK-DP.2` | Acta de conformidad firmada. |

---

## 👥 Resumen Verificado de Carga por Integrante (Suma Exacta = 234 horas)

| Integrante | Rol Principal | Enfoque de Tareas | Tareas Asignadas | Carga Exacta |
|---|---|---|:---:|:---:|
| **Aron Cachicatari** | Desarrollador Full-Stack & Líder Técnico | Clean Architecture, Laravel API, MySQL 3FN, PWA Infra y Docker. | 28 | **106 h** |
| **Luis Condori** | Diseñador UI/UX & Analista Funcional | Vistas React/Tailwind Mobile-first, POS táctil, catálogo público y dashboard. | 17 | **67 h** |
| **Giorgini Disalvatore** | Analista de Calidad (QA) & Scrum Master | PHPUnit, Vitest, Playwright E2E, seguridad OWASP y verificación `CP-01..77`. | 16 | **47 h** |
| **Johan Mamani** | Líder / Jefe de Proyecto & Product Owner | Revisiones de Sprint (Reviews), validación comercial, UAT y cierre. | 4 | **14 h** |
| **TOTAL EQUIPO** | **Pollitos Design (4 Integrantes)** | **Ejecución Integral de los 4 Sprints** | **65 Tasks** | **234 h** |

### 🛡️ Protocolo de Mitigación de Cuello de Botella en Sprint 1 (Balanceo de Carga)
Dado que Aron C. concentra **106 h globales** (**36 h en Sprint 1** sobre la ruta crítica de `HU-01`..`HU-04`), se aplican 3 reglas obligatorias desde Sprint 0:
1. **Desacople temprano de scaffolding (`S0-04`):** El setup base de contenedores, Laravel y Vite sale de Sprint 1 hacia **Sprint 0**, liberando el arranque inmediato de `TSK-01.1` y `TSK-01.2`.
2. **Co-desarrollo de catálogos (`TSK-03.1` / `TSK-03.2`) y contratos en paralelo:** Gracias a [`docs/api/openapi.yaml`](../api/openapi.yaml), Luis C. inicia todas las vistas Frontend (`TSK-01.4`, `TSK-02.3`, `TSK-03.3`) con *mocking* JSON sin esperar al backend; además, Giorgini D. apoya en las pruebas unitarias tempranas de repositorios y CRUD de catálogos (`TSK-03.1`).
3. **Priorización estricta por holgura:** Ante cualquier desviación en Sprint 1, Aron C. atiende únicamente tareas con **Holgura = 0 h (`Ruta Crítica`)** antes de tomar ramas con holgura positiva (ej. `TSK-18.3` o `HU-15..16`).
4. **Protocolo TDD y Code Review HRT en cada Task:** Toda tarea de implementación en `backend/` aplica ciclo `RED → GREEN → REFACTOR` (estructura AAA con Fakes en memoria, cobertura `>= 80%`) y se integra mediante PR efímero `< 24 h` con revisión cruzada HRT (`OBS-01..N`, cierre `LGTM`). Para demostración temprana de Unidad II (Semanas 11–16), el equipo ejecuta además el **Slice Vertical Crítico MVP** (`Health` + `HU-01` Login `RF-06` + `HU-15` Catálogo Público sin `precio_compra` + `HU-09` Venta POS ACID `FOR UPDATE`).
