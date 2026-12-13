# Product Backlog Priorizado — SYSELL Web v2.0 (Doc. v2.2)

> **Proyecto:** SYSELL Web — Sistema de Gestión Comercial para Tienda de Ropa para Varón (*Machi's*)  
> **Metodología:** Híbrida RUP + Scrum  
> **Equipo:** Pollitos Design — ESIS, UNJBG  
> **Horizonte:** Sprint 0 de preparación (3 días) + 4 Sprints semanales de 7 días (28 días de construcción)  
> **Capacidad Estimada:** 20–25 Story Points por Sprint (**Total: 94 SP exactos**, escala Fibonacci)  
> **Fecha de Actualización:** Octubre 2026  

---

## 1. Filtros de Calidad del Backlog: DoR y DoD

### 1.1. Definition of Ready (DoR)
Una Historia de Usuario puede ingresar a un Sprint Planning solo si satisface:
1. Formato estándar *"Como [rol], Quiero [acción], Para [beneficio]"*.
2. Criterios de aceptación verificables en sintaxis Gherkin (*Dado / Cuando / Entonces*).
3. Estimación consensuada mediante Planning Poker en escala Fibonacci (`1, 2, 3, 5, 8, 13`).
4. Sin dependencias circulares o bloqueantes asignadas a sprints posteriores.
5. Desglose arquitectónico en Clean Architecture + CQRS (PHP 8.2/Laravel + React 18/TS) y tablas reales de `database/schema.sql`.
6. Mockup o contrato `/api/v1/` definido y trazabilidad explícita hacia `RF-01..RF-77`.

### 1.2. Definition of Done (DoD)
Una Historia de Usuario se considera **Terminada (Done)** únicamente cuando:
1. El código cumple Clean Architecture (Capa de Dominio libre de dependencias externas) y PSR-12 / TypeScript `strict`.
2. Pruebas unitarias (≥ 80% backend, ≥ 70% frontend) e integración API/BD pasan al 100%.
3. Criterios Gherkin y Casos de Prueba `CP-XX` / `CP-NF-XX` validados por QA (Giorgini Disalvatore).
4. Pull Request revisado por el Tech Lead (Aron Cachicatari) con pipeline CI en verde (sin errores bloqueantes).
5. Migraciones/scripts SQL verificados en contenedor Docker MySQL 8.0 y aceptación del Product Owner (Johan Mamani).

---

## 2. Matriz Maestra del Product Backlog (18 Historias de Usuario — 94 SP)

| Prio. | ID HU | Épica | Título de la Historia de Usuario | SP | MoSCoW | RFs Cubiertos | Dependencias | Sprint | DoR |
|:---:|:---:|---|---|:---:|:---:|---|---|:---:|:---:|
| **1** | `HU-01` | EP-01 Seguridad | Autenticación Sanctum, Bloqueo al 3er Fallo y Logout | 5 | **MUST** | `RF-01..06`, `RF-09` | Ninguna | Sprint 1 | **READY** |
| **2** | `HU-02` | EP-01 Seguridad | Control RBAC y Administración Centralizada de Usuarios | 5 | **MUST** | `RF-07`, `RF-08`, `RF-10..14`, `RF-73` | `HU-01` | Sprint 1 | **READY** |
| **3** | `HU-03` | EP-02 Catálogo | Gestión de Catálogos Maestros Cerrados | 3 | **MUST** | `RF-26..34`, `RF-74` | `HU-01`, `HU-02` | Sprint 1 | **READY** |
| **4** | `HU-04` | EP-02 Catálogo | Registro de Prendas, Fotos HD, Variantes SKU y Stock Inicial | 8 | **MUST** | `RF-15`, `RF-17`, `RF-19` | `HU-03` | Sprint 1 | **READY** |
| **5** | `HU-05` | EP-02 Catálogo | Edición de Prendas, Precios y Filtro por Rango Tarifario | 3 | **MUST** | `RF-16`, `RF-39` | `HU-04` | Sprint 1 | **READY** |
| **6** | `HU-18` | EP-07 Auditoría | Bitácora Inmutable de Auditoría y Trazabilidad Forense | 5 | **MUST** | `RNF-04` (transversal) | `HU-01`, `HU-02` | Sprint 2 | **READY** |
| **7** | `HU-06` | EP-03 Inventario | Consulta Multilocal, Búsqueda Predictiva y Filtros Combinables | 5 | **MUST** | `RF-18`, `RF-22`, `RF-35..38`, `RF-75` | `HU-04`, `HU-05` | Sprint 2 | **READY** |
| **8** | `HU-07` | EP-03 Inventario | Kardex de Ajustes, Ingresos por Compra y Transferencias | 8 | **MUST** | `RF-20` | `HU-06`, `HU-18` | Sprint 2 | **READY** |
| **9** | `HU-08` | EP-03 Inventario | Umbrales Mínimos, Alertas Críticas y Reposición Multilocal | 5 | **SHOULD** | `RF-23..25`, `RF-77` | `HU-06` | Sprint 2 | **READY** |
| **10** | `HU-09` | EP-04 POS | Terminal de Venta Rápida, Carrito, Descuentos y Descuento ACID | 8 | **MUST** | `RF-21`, `RF-40..44`, `RF-47` | `HU-04`, `HU-06` | Sprint 3 | **READY** |
| **11** | `HU-10` | EP-04 POS | Liquidación Multitendencia de Medios de Pago Mixtos y Vuelto | 5 | **MUST** | `RF-45`, `RF-46` | `HU-09` | Sprint 3 | **READY** |
| **12** | `HU-11` | EP-04 POS | Emisión, Impresión Térmica/PDF y Envío de Tickets Internos | 5 | **MUST** | `RF-48..50`, `RF-76` | `HU-10` | Sprint 3 | **READY** |
| **13** | `HU-12` | EP-04 POS | Historial de Ventas y Anulación Supervisada con Restitución | 5 | **SHOULD** | `RF-51..53` | `HU-11`, `HU-18` | Sprint 3 | **READY** |
| **14** | `HU-13` | EP-05 Offline POS | Operación de Ventas POS en Modo Offline (IndexedDB / PWA) | 5 | **MUST** | `RF-54` | `HU-09..11` | Sprint 4 | **READY** |
| **15** | `HU-14` | EP-05 Offline POS | Sincronización Automática por Lotes y Alertas de Discrepancia | 3 | **MUST** | `RF-55` | `HU-13` | Sprint 4 | **READY** |
| **16** | `HU-15` | EP-06 Web Pública | Catálogo Digital Público Responsivo, Filtros y Galería HD | 5 | **MUST** | `RF-67..69`, `RF-72` | `HU-04`, `HU-06` | Sprint 4 | **READY** |
| **17** | `HU-16` | EP-06 Web Pública | Disponibilidad Física por Tienda, Mapa y Compartir WhatsApp | 3 | **COULD** | `RF-70`, `RF-71` | `HU-15` | Sprint 4 | **READY** |
| **18** | `HU-17` | EP-07 Analítica | Tablero Gerencial, Comparativo Locales, Rankings y PDF/Excel | 8 | **SHOULD** | `RF-56..66` | `HU-09`, `HU-10`, `HU-12` | Sprint 4 | **READY** |

---

## 3. Distribución de Carga y Capacidad por Sprint (Verificada)

| Sprint | Fase RUP | Duración | Historias Asignadas | Story Points | % Total | Estado Capacidad (20–25 SP) |
|---|---|---|---|:---:|:---:|:---:|
| **Sprint 1** | Elaboración | Semana 1 (Días 1–7) | `HU-01`, `HU-02`, `HU-03`, `HU-04`, `HU-05` | **24 SP** | 25.5% | En rango |
| **Sprint 2** | Construcción I | Semana 2 (Días 8–14) | `HU-06`, `HU-07`, `HU-08`, `HU-18` | **23 SP** | 24.5% | En rango |
| **Sprint 3** | Construcción II | Semana 3 (Días 15–21) | `HU-09`, `HU-10`, `HU-11`, `HU-12` | **23 SP** | 24.5% | En rango |
| **Sprint 4** | Transición | Semana 4 (Días 22–28) | `HU-13`, `HU-14`, `HU-15`, `HU-16`, `HU-17` + UAT/Docker | **24 SP** | 25.5% | En rango |
| **TOTAL** | **Ciclo Completo** | **28 días (+3d Sprint 0)** | **18 Historias de Usuario (77/77 RFs)** | **94 SP** | **100.0%** | **Balanceado** |

---

## 4. Clasificación MoSCoW del Alcance Global (Verificada)

* **MUST HAVE — 14 Historias (`73 SP` / `77.7%`):**  
  `HU-01` (5), `HU-02` (5), `HU-03` (3), `HU-04` (8), `HU-05` (3), `HU-06` (5), `HU-07` (8), `HU-09` (8), `HU-10` (5), `HU-11` (5), `HU-13` (5), `HU-14` (3), `HU-15` (5), `HU-18` (5).
* **SHOULD HAVE — 3 Historias (`18 SP` / `19.1%`):**  
  `HU-08` (5 — Alertas y sugerencias de reposición), `HU-12` (5 — Historial y anulación supervisada), `HU-17` (8 — Reportería estratégica y exportación PDF/Excel).
* **COULD HAVE — 1 Historia (`3 SP` / `3.2%`):**  
  `HU-16` (3 — Mapa de tiendas y difusión por WhatsApp/OpenGraph).
* **WON'T HAVE (Roadmap Fase 2 / v2.1):**  
  Turnos de apertura/cierre y arqueo ciego de caja chica (`turnos_caja`, `movimientos_caja`), directorio CRM independiente de clientes/proveedores y órdenes de compra (`clientes`, `proveedores`, `ordenes_compra`), pasarela de pagos online y facturación electrónica OSE/SUNAT (en v2.0 se emiten exclusivamente tickets de control interno según `RF-76`).
