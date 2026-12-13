# Historias de Usuario — SYSELL Web v2.0 (Doc. v2.2)

Este directorio contiene las **18 Historias de Usuario (HU-01 a HU-18)** agrupadas en **7 Épicas (`EP-01` a `EP-07`)**, reconciliadas al **100%** con los **77 Requisitos Funcionales Oficiales (`RF-01` a `RF-77`)**, los **14 RNFs (`RNF-01` a `RNF-14`)**, los **15 Casos de Uso (`CU-01` a `CU-15`)**, las **17 tablas de [`database/schema.sql`](../../database/schema.sql)** y el stack oficial **PHP 8.2/Laravel + React 18/TypeScript + MySQL 8.0**.

---

## Estructura de Carpetas

```text
docs/historias_de_usuario/
├── README.md                              ← Índice general y Matriz Oficial de Reconciliación
├── matriz_tasks_sprint_backlog.md         ← Desglose exacto de 65 tareas técnicas (234 h)
├── EP-01_seguridad_acceso.md              ← HU-01, HU-02 (10 SP)
├── EP-02_catalogo_prendas.md              ← HU-03, HU-04, HU-05 (14 SP)
├── EP-03_inventario_kardex_alertas.md     ← HU-06, HU-07, HU-08 (18 SP)
├── EP-04_punto_de_venta_pos.md            ← HU-09, HU-10, HU-11, HU-12 (23 SP)
├── EP-05_continuidad_offline_pos.md       ← HU-13, HU-14 (8 SP — Continuidad Offline POS)
├── EP-06_catalogo_digital_publico.md      ← HU-15, HU-16 (8 SP — Catálogo Digital Público)
└── EP-07_analitica_auditoria.md           ← HU-17, HU-18 (13 SP — Reportes y Auditoría)
```

---

## Matriz Oficial de Reconciliación: 18 HUs ↔ 77 RFs ↔ 15 CUs ↔ 4 Sprints

| ID HU | Épica | Título de la Historia de Usuario | SP | MoSCoW | RFs Cubiertos (77/77) | Casos de Uso | Sprint |
|:---:|---|---|:---:|:---:|---|:---:|:---:|
| **HU-01** | EP-01 Seguridad | Autenticación Sanctum, Bloqueo al 3er Fallo y Logout | 5 | **MUST** | `RF-01` a `RF-06`, `RF-09` | `CU-01`, `CU-03` | Sprint 1 |
| **HU-02** | EP-01 Seguridad | Control RBAC y Administración Centralizada de Usuarios | 5 | **MUST** | `RF-07`, `RF-08`, `RF-10` a `RF-14`, `RF-73` | `CU-02` | Sprint 1 |
| **HU-03** | EP-02 Catálogo | Gestión de Catálogos Maestros Cerrados | 3 | **MUST** | `RF-26` a `RF-34`, `RF-74` | `CU-07` | Sprint 1 |
| **HU-04** | EP-02 Catálogo | Registro de Prendas, Fotos HD, Variantes SKU y Stock Inicial | 8 | **MUST** | `RF-15`, `RF-17`, `RF-19` | `CU-05` | Sprint 1 |
| **HU-05** | EP-02 Catálogo | Edición de Prendas, Precios y Filtro por Rango Tarifario | 3 | **MUST** | `RF-16`, `RF-39` | `CU-04`, `CU-05` | Sprint 1 |
| **HU-06** | EP-03 Inventario | Consulta Multilocal, Búsqueda Predictiva y Filtros Combinables | 5 | **MUST** | `RF-18`, `RF-22`, `RF-35` a `RF-38`, `RF-75` | `CU-04` | Sprint 2 |
| **HU-07** | EP-03 Inventario | Kardex de Ajustes, Ingresos por Compra y Transferencias | 8 | **MUST** | `RF-20` | `CU-06` | Sprint 2 |
| **HU-08** | EP-03 Inventario | Umbrales Mínimos, Alertas Críticas y Sugerencias de Reposición | 5 | **SHOULD** | `RF-23`, `RF-24`, `RF-25`, `RF-77` | `CU-06` | Sprint 2 |
| **HU-09** | EP-04 POS | Terminal de Venta Rápida, Carrito, Descuentos y Descuento ACID | 8 | **MUST** | `RF-21`, `RF-40` a `RF-44`, `RF-47` | `CU-08` | Sprint 3 |
| **HU-10** | EP-04 POS | Liquidación Multitendencia de Medios de Pago Mixtos y Vuelto | 5 | **MUST** | `RF-45`, `RF-46` | `CU-08` | Sprint 3 |
| **HU-11** | EP-04 POS | Emisión, Impresión Térmica/PDF y Envío de Tickets Internos | 5 | **MUST** | `RF-48` a `RF-50`, `RF-76` | `CU-09` | Sprint 3 |
| **HU-12** | EP-04 POS | Historial de Ventas y Anulación Supervisada con Restitución | 5 | **SHOULD** | `RF-51` a `RF-53` | `CU-11`, `CU-12` | Sprint 3 |
| **HU-13** | EP-05 Offline POS | Operación de Ventas POS en Modo Offline (IndexedDB / PWA) | 5 | **MUST** | `RF-54` | `CU-10` | Sprint 4 |
| **HU-14** | EP-05 Offline POS | Sincronización Automática por Lotes y Alertas de Discrepancia | 3 | **MUST** | `RF-55` | `CU-10` | Sprint 4 |
| **HU-15** | EP-06 Web Pública | Catálogo Digital Público Responsivo, Filtros y Galería HD | 5 | **MUST** | `RF-67`, `RF-68`, `RF-69`, `RF-72` | `CU-15` | Sprint 4 |
| **HU-16** | EP-06 Web Pública | Disponibilidad Física por Tienda, Mapa y Compartir WhatsApp | 3 | **COULD** | `RF-70`, `RF-71` | `CU-15` | Sprint 4 |
| **HU-17** | EP-07 Analítica | Tablero Gerencial, Comparativo Locales, Rankings y PDF/Excel | 8 | **SHOULD** | `RF-56` a `RF-66` | `CU-13`, `CU-14` | Sprint 4 |
| **HU-18** | EP-07 Auditoría | Bitácora Inmutable de Auditoría y Trazabilidad Forense | 5 | **MUST** | `RNF-04` (transversal a `RF-06`, `RF-08`, `RF-12..14`, `RF-53`) | `CU-01`, `CU-02`, `CU-12` | Sprint 2 |

**Verificación Matemática Oficial:**
- **Total de Historias:** 18 HUs (`100%` en escala Fibonacci: `3, 5, 8`).
- **Total Story Points:** `24 (S1) + 23 (S2) + 23 (S3) + 24 (S4)` = **94 SP exactos** (todos dentro de la capacidad `20–25 SP/sprint`).
- **Distribución MoSCoW:** **MUST** = 14 HUs (`73 SP` / `77.7%`) | **SHOULD** = 3 HUs (`18 SP` / `19.1%`) | **COULD** = 1 HU (`3 SP` / `3.2%`).
- **Alcance Fase 2 (Won't Have en MVP v2.0):** Turnos/arqueo formal de caja física (`turnos_caja`, `movimientos_caja`), CRM de clientes/proveedores con órdenes de compra dedicadas y facturación electrónica SUNAT/IGV quedan formalmente diferidos a la Fase 2 para preservar coherencia 100% con el esquema de 17 tablas y `RF-76`.
