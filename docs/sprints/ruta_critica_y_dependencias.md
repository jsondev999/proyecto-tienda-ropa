# Ruta Crítica (CPM), Dependencias Estrictas y Plan de Ejecución Paralela

**Proyecto:** SYSELL Web v2.0 — Sistema de Gestión Comercial para Tienda de Ropa para Varón (*Machi's*)  
**Revisión Documental:** v2.2  
**Fuente de Tareas e Issues:** [`matriz_tasks_sprint_backlog.md`](../historias_de_usuario/matriz_tasks_sprint_backlog.md) (`4` actividades Sprint 0 + `65` tareas técnicas Sprints 1–4 = `234 h` / `94 SP`)  
**Visor Interactivo (69 Issues + Bloqueos):** [Diagrama de Gantt Web Interactivo (69 issues + flechas de bloqueo)](gantt-ruta-critica.html) *(generado desde [`linear_import_issues.json`](linear_import_issues.json))*  
**Regla de Oro de Desarrollo:** **Ninguna issue/task pasa a estado *In Progress* si al menos una de sus issues predecesoras (`Blocked By`) no está en estado *Done (PR revisado bajo protocolo HRT con `LGTM` y CI verde en `main` bajo Trunk-Based Development)*.**

> **Slice Vertical Crítico MVP (Unidad II — Semanas 11–16):** Sin esperar al cierre secuencial completo de los Sprints 2–4, los pilares de demostración continua (`Health` + `HU-01` Auth `RF-06` + `HU-15` Catálogo Público sin `precio_compra` + `HU-09` Venta POS ACID) se implementan incrementalmente mediante TDD (`>= 80%`), OpenAPI 3.1.0 certificado y Docker Cloud-Ready 12-Factor.

---

## 🧭 1. Mapa Maestro de Organización (Milestones ↔ Módulos ↔ Épicas ↔ EDT ↔ HUs ↔ Tasks)

| Milestone | Sprint | Módulo Funcional (`RF`) | Épica(s) | Paquete EDT | HUs Asignadas (SP) | Tasks / Issues | Carga Total |
|:---:|:---:|---|---|---|---|---|---:|
| **M0 — Entry Gate** | **Sprint 0** *(3 d)* | Transversal (Infra, Git, OpenAPI, UI) | *Habilitación Pre-Sprint* | `1.3.3.8` (prep.) | *Entry Gate (0 SP)* | `S0-01` a `S0-04` (4 prep) | *Pre-sprint* |
| **M1 — Base & Catálogo** | **Sprint 1** *(Sem. 1)* | **M1** Seguridad (`RF-01..14,73`) + **M2** Catálogo (`RF-15..17,19,26..34,39,74`) | `EP-01`, `EP-02` | `1.3.3.1`, `1.3.3.2` | `HU-01`..`HU-05` (**24 SP**) | `TSK-01.1` a `TSK-05.3` (20) | **68 h** |
| **M2 — Inventario & Kardex** | **Sprint 2** *(Sem. 2)* | **M2** Stock/Kardex/Alertas (`RF-18,20,22..25,35..38,75,77`) + `RNF-04` | `EP-07` (`HU-18`), `EP-03` | `1.3.3.7` (aud.), `1.3.3.3` | `HU-18`, `HU-06`..`HU-08` (**23 SP**) | `TSK-18.1` a `TSK-08.3` (15) | **52 h** |
| **M3 — POS & Tickets** | **Sprint 3** *(Sem. 3)* | **M3** Ventas POS, Pagos Declarativos, Tickets y Anulación (`RF-21,40..53,76`) | `EP-04` | `1.3.3.4` | `HU-09`..`HU-12` (**23 SP**) | `TSK-09.1` a `TSK-12.3` (13) | **48 h** |
| **M4 — Offline, Web & Cierre** | **Sprint 4** *(Sem. 4)* | **M3** Offline (`RF-54..55`) + **M4** Analítica (`RF-56..66`) + **M5** Web (`RF-67..72`) | `EP-05`, `EP-06`, `EP-07` (`HU-17`) | `1.3.3.5`, `1.3.3.6`, `1.3.3.7`, `1.3.3.8` | `HU-13`..`HU-17` + Cierre (**24 SP**) | `TSK-13.1` a `TSK-DP.3` (17) | **66 h** |
| **TOTAL** | **4 Sprints** | **5 Módulos (`M1`–`M5`, `77 RFs + 14 RNFs`)** | **7 Épicas** | **8 Paquetes (`1.3.3.1..8`)** | **18 HUs (94 SP Fibonacci)** | **4 Prep + 65 Tasks (69)** | **234 h** |

---

## 🔥 2. Ruta Crítica Formal (CPM — Critical Path Method)

Se verificaron ambos niveles de planificación mediante análisis matemático de grafos acíclicos dirigidos (DAG — **0 ciclos**, **0 dependencias hacia atrás entre Sprints**):

1. **Ruta Crítica a Nivel de Historias de Usuario (`60 SP` / `63.8 %` del Backlog):**
   ```text
   HU-01 (5 SP) ─► HU-02 (5 SP) ─► HU-03 (3 SP) ─► HU-04 (8 SP) ─► HU-05 (3 SP)
   ─► HU-06 (5 SP) ─► HU-09 (8 SP) ─► HU-10 (5 SP) ─► HU-11 (5 SP) ─► HU-12 (5 SP) ─► HU-17 (8 SP)
   ```
   *(Cualquier retraso en estas 11 HUs desplaza la fecha de entrega; `HU-18`, `HU-07`, `HU-08`, `HU-13..14` y `HU-15..16` operan en carriles con holgura a nivel de Sprint).*

2. **Ruta Crítica Estricta a Nivel de Tasks / Issues (`94 horas netas` de camino crítico sobre `234 h` de esfuerzo total):**
   - El paralelismo real entre Backend, Frontend y carriles independientes comprime **234 h de trabajo total** en un horizonte secuencial mínimo de **94 h** (**aceleración de 2.49×**).
   - Existen **34 issues críticas (`Holgura = 0 h`)** distribuidas en las compuertas `M0 → M1 → M2 → M3 → M4`:
     - **M0 (3 críticas):** `S0-01` + `S0-02` → `S0-04`
     - **M1 (11 críticas, incluye 2 ramas empatadas de 25 h):** `TSK-01.1` → `TSK-01.3` → `TSK-02.1` → (`TSK-02.2 → TSK-02.4 → TSK-03.4 → TSK-04.4` ∥ `TSK-03.2 → TSK-04.2 → TSK-05.1`) → `TSK-05.3`
     - **M2 (7 críticas, ramas empatadas hasta `ES=43 h`):** `TSK-18.1` + `TSK-06.1` → `TSK-18.2` + `TSK-06.2` → `TSK-07.2` → `TSK-07.4` → `TSK-08.3`
     - **M3 (6 críticas):** `TSK-09.1` → `TSK-09.2` → `TSK-10.1` → `TSK-11.1` → `TSK-12.1` → `TSK-12.3`
     - **M4 (7 críticas, la rama Offline `HU-13 → HU-14` domina el camino por `3 h` sobre `HU-17`):** `TSK-13.1` → `TSK-13.2` → `TSK-14.1` → `TSK-14.2` → `TSK-DP.1` → `TSK-DP.2` → `TSK-DP.3`

### Grafo Visual de Dependencias y Carriles Paralelos

```mermaid
flowchart LR
    classDef crit fill:#ffe4e6,stroke:#e11d48,stroke-width:2px,color:#881337,font-weight:bold
    classDef par fill:#e0f2fe,stroke:#0284c7,stroke-width:1.5px,color:#0c4a6e
    classDef gate fill:#dcfce7,stroke:#16a34a,stroke-width:2px,color:#14532d,font-weight:bold

    subgraph M0["M0: Entry Gate (Sprint 0)"]
        S01["S0-01 Git/PRs"]:::crit
        S02["S0-02 OpenAPI"]:::crit
        S03["S0-03 Wireframes (FL=7h)"]:::par
        S04["S0-04 Monorepo+Docker"]:::crit
        S01 --> S04
        S02 --> S04
    end

    subgraph M1["M1: Sprint 1 (0h -> 25h)"]
        T011["TSK-01.1 Arch/HTTP (4h)"]:::crit
        T012["TSK-01.2 BD Usuario (FL=1h)"]:::par
        T013["TSK-01.3 Login/Sanctum (4h)"]:::crit
        T014["TSK-01.4 LoginView (FL=3h)"]:::par
        T021["TSK-02.1 RBAC Middleware (3h)"]:::crit
        T022["TSK-02.2 CRUD Usuarios (4h)"]:::crit
        T032["TSK-03.2 API Catálogos (4h)"]:::crit
        T042["TSK-04.2 Handler Prendas/SKU (5h)"]:::crit
        T051["TSK-05.1 Edit Precios (3h)"]:::crit
        T053["M1 Gate: TSK-05.3 Review 1 (2h)"]:::gate
        S04 --> T011 --> T013 --> T021 --> T022 --> T053
        S04 --> T012 --> T013
        T011 --> T014 --> T053
        T021 --> T032 --> T042 --> T051 --> T053
    end

    subgraph M2["M2: Sprint 2 (25h -> 43h)"]
        T181["TSK-18.1 BD Auditoría (3h)"]:::crit
        T182["TSK-18.2 Suscriptores (4h)"]:::crit
        T061["TSK-06.1 Query Inventario (3h)"]:::crit
        T062["TSK-06.2 API Inventario (4h)"]:::crit
        T072["TSK-07.2 Kardex GET/POST (5h)"]:::crit
        T074["TSK-07.4 QA Kardex (3h)"]:::crit
        T08["TSK-08.1/08.2 Alertas (FL=4-7h)"]:::par
        T083["M2 Gate: TSK-08.3 Review 2 (3h)"]:::gate
        T053 --> T181 --> T182 --> T072 --> T074 --> T083
        T053 --> T061 --> T062 --> T072
        T062 --> T08 --> T083
    end

    subgraph M3["M3: Sprint 3 (43h -> 65h)"]
        T091["TSK-09.1 BD Ventas/UUID (3h)"]:::crit
        T092["TSK-09.2 Handler POS ACID (5h)"]:::crit
        T093["TSK-09.3 TerminalPosView (FL=2h)"]:::par
        T101["TSK-10.1 Pagos Declarativos (3h)"]:::crit
        T111["TSK-11.1 Tickets DomPDF (4h)"]:::crit
        T121["TSK-12.1 Anulación DS-08 (4h)"]:::crit
        T123["M3 Gate: TSK-12.3 Review 3 (3h)"]:::gate
        T083 --> T091 --> T092 --> T101 --> T111 --> T121 --> T123
        T083 --> T093 --> T123
    end

    subgraph M4["M4: Sprint 4 (65h -> 94h)"]
        T131["TSK-13.1 PWA/IndexedDB (4h)"]:::crit
        T132["TSK-13.2 UI Offline/OFF- (4h)"]:::crit
        T141["TSK-14.1 Sync Idempotente (4h)"]:::crit
        T142["TSK-14.2 QA Sync/Conflicto (3h)"]:::crit
        CAT["Carril HU-15..16 Catálogo Web (FL=4-5h)"]:::par
        REP["Carril HU-17 Reportes PDF/XLSX (FL=3-8h)"]:::par
        DP1["TSK-DP.1 Docker+Backup (4h)"]:::crit
        DP2["TSK-DP.2 E2E+OWASP (4h)"]:::crit
        DP3["M4 Gate: TSK-DP.3 UAT v2.0 (6h)"]:::gate
        T123 --> T131 --> T132 --> T141 --> T142 --> DP1 --> DP2 --> DP3
        T123 --> CAT --> DP1
        T123 --> REP --> DP1
    end
```

### Diagrama de Gantt (Vista Web Nativa en GitHub — M0 a M4)

> Para explorar las **69 issues (`SYS-2..SYS-70` / `#3..#71`)** con zoom horario (`0h..94h`), holgura `EF→LF` y flechas interactivas `blockedBy`, abre el [Diagrama de Gantt Web Interactivo (69 issues + flechas de bloqueo)](gantt-ruta-critica.html). A continuación se muestra el cronograma encadenado (`after`) renderizable directamente en GitHub Web:

```mermaid
gantt
    title Cronograma Gantt CPM y Bloqueos Estrictos — SYSELL Web v2.0 (M0 a M4)
    dateFormat  YYYY-MM-DD
    axisFormat  %d/%m

    section M0 — Entry Gate (Sprint 0)
    S0-01 Gobernanza TBD y CI estrictos        :crit, done, s01, 2026-05-01, 1d
    S0-02 Contrato OpenAPI 3.1.0 y Redocly     :crit, done, s02, 2026-05-01, 1d
    S0-03 Wireframes UI y Maquetacion fiel     :done, s03, 2026-05-01, 1d
    S0-04 Monorepo, Lockfiles y Docker no-root :crit, active, s04, after s01 s02, 1d

    section M1 — Base & Catálogo (Sprint 1)
    TSK-01.1 Clean Arch + CQRS y Probes (4h)   :crit, active, t011, after s04, 1d
    TSK-01.2 BD Usuarios y Locales (3h)        :t012, after s04, 1d
    TSK-01.3 Login RF-06 y Sanctum (4h)        :crit, active, t013, after t011 t012, 1d
    TSK-01.4 LoginView.tsx (4h)                :t014, after t011 s03, 1d
    TSK-03.1 Catalogos Maestros BD RF-74 (3h)  :t031, after t012, 1d
    TSK-02.1 RBAC Middleware CheckRole (3h)    :crit, t021, after t013, 1d
    TSK-02.2 CRUD Usuarios Admin (4h)          :crit, t022, after t021, 1d
    TSK-03.2 API Catalogos RF-28 (4h)          :crit, t032, after t031 t021, 1d
    TSK-02.4 QA Seguridad RBAC CP-07..14 (3h)  :crit, t024, after t022, 1d
    TSK-04.2 Handler Prendas + SKU (5h)        :crit, t042, after t032, 1d
    TSK-03.4 QA Catalogos CP-26..34 (2h)       :crit, t034, after t024 t032, 1d
    TSK-04.4 QA Prendas y Stock (3h)           :crit, t044, after t034 t042, 1d
    TSK-05.1 Actualizar Producto RF-16 (3h)    :crit, t051, after t042, 1d
    TSK-05.3 Gate M1 Sprint Review 1 (2h)      :crit, milestone, m1gate, after t044 t051, 1d

    section M2 — Inventario & Kardex (Sprint 2)
    TSK-18.1 Auditoria INSERT ONLY (3h)        :crit, t181, after m1gate, 1d
    TSK-06.1 Query Inventario Multilocal (3h)  :crit, t061, after m1gate, 1d
    TSK-18.2 Suscriptores Auditoria (4h)       :crit, t182, after t181, 1d
    TSK-06.2 API Inventario RF-75 (4h)         :crit, t062, after t061, 1d
    TSK-07.2 Kardex y Traslados ACID (5h)      :crit, t072, after t182 t062, 1d
    TSK-08.1/08.2 Alertas Stock Minimo (4h)    :t081, after t062, 1d
    TSK-07.4 QA Kardex Concurrencia (3h)       :crit, t074, after t072, 1d
    TSK-08.3 Gate M2 Sprint Review 2 (3h)      :crit, milestone, m2gate, after t074 t081, 1d

    section M3 — POS & Tickets (Sprint 3)
    TSK-09.1 BD Ventas + client_uuid (3h)      :crit, t091, after m2gate, 1d
    TSK-09.3 TerminalPosView.tsx (5h)          :t093, after m2gate, 1d
    TSK-09.2 Venta ACID FOR UPDATE (5h)        :crit, active, t092, after t091, 1d
    TSK-10.1 Pagos Declarativos Mixtos (3h)    :crit, t101, after t092, 1d
    TSK-11.1 Tickets DomPDF sin SUNAT (4h)     :crit, t111, after t101, 1d
    TSK-12.1 Anulacion Supervisada DS-08 (4h)  :crit, t121, after t111, 1d
    TSK-12.3 Gate M3 Sprint Review 3 (3h)      :crit, milestone, m3gate, after t121 t093, 1d

    section M4 — Offline, Web & Cierre (Sprint 4)
    TSK-13.1 Vite PWA + IndexedDB (4h)         :crit, t131, after m3gate, 1d
    TSK-15.1 Endpoints Publicos Catalogo (4h)  :active, t151, after m3gate, 1d
    TSK-17.1 Reportes BI + Presets (4h)        :t171, after m3gate, 1d
    TSK-13.2 UI Offline y Cola Local (4h)      :crit, t132, after t131, 1d
    TSK-14.1 Sync Lote Idempotente (4h)        :crit, t141, after t132, 1d
    TSK-14.2 QA Reintentos y Conflictos (3h)   :crit, t142, after t141, 1d
    TSK-16.2 QA Vitrina Movil CP-70..71 (3h)   :t162, after t151, 2d
    TSK-17.4 QA Reportes PDF/XLSX (3h)         :t174, after t171, 2d
    TSK-DP.1 Docker GHCR + Backup RNF-01 (4h)  :crit, dp1, after t142 t162 t174, 1d
    TSK-DP.2 Suite E2E Playwright + OWASP (4h) :crit, dp2, after dp1, 1d
    TSK-DP.3 Gate M4 UAT Machis v2.0.0 (6h)    :crit, milestone, dp3, after dp2, 1d
```

---

## 📋 3. Tabla Completa de Precedencias Estrictas y CPM (69 Issues)

> Leyenda: `ES`/`EF` = Inicio/Fin más temprano (horas acumuladas desde Sprint 1); `LS`/`LF` = Inicio/Fin más tardío; `Holgura = LS - ES`. Toda issue con `Holgura = 0h` integra la **Ruta Crítica**.

| ID | Milestone | HU | Resp. | Est. | Depende de (`Blocked By`) | ES | EF | LS | LF | Holgura | Crítica | Ejecución Paralela Permitida |
|---|:---:|:---:|---|:---:|---|---:|---:|---:|---:|---:|:---:|---|
| `S0-01` | M0 | Gate | Aron C. / Giorgini D. | 0d | — | 0 | 0 | 0 | 0 | **0h** | **SÍ** | Sí, en paralelo con `S0-02` y `S0-03` |
| `S0-02` | M0 | Gate | Aron C. | 0d | — | 0 | 0 | 0 | 0 | **0h** | **SÍ** | Sí, en paralelo con `S0-01` y `S0-03` |
| `S0-03` | M0 | Gate | Luis C. / Johan M. | 0d | — | 0 | 0 | 7 | 7 | 7h | No | Sí, en paralelo con `S0-01` y `S0-02` |
| `S0-04` | M0 | Gate | Aron C. | 0d | `S0-01`, `S0-02` | 0 | 0 | 0 | 0 | **0h** | **SÍ** | Bloqueada hasta cerrar Git + OpenAPI |
| `TSK-01.1` | M1 | `HU-01` | Aron C. | 4h | `S0-04` | 0 | 4 | 0 | 4 | **0h** | **SÍ** | En paralelo con `TSK-01.2` |
| `TSK-01.2` | M1 | `HU-01` | Aron C. | 3h | `S0-04` | 0 | 3 | 1 | 4 | 1h | No | En paralelo con `TSK-01.1` |
| `TSK-01.3` | M1 | `HU-01` | Aron C. | 4h | `TSK-01.1`, `TSK-01.2` | 4 | 8 | 4 | 8 | **0h** | **SÍ** | En paralelo con `TSK-01.4` y `TSK-03.1` |
| `TSK-01.4` | M1 | `HU-01` | Luis C. | 4h | `TSK-01.1`, `S0-03` | 4 | 8 | 7 | 11 | 3h | No | En paralelo con `TSK-01.3` (usa mock OpenAPI) |
| `TSK-01.5` | M1 | `HU-01` | Giorgini D. | 3h | `TSK-01.3`, `TSK-01.4` | 8 | 11 | 12 | 15 | 4h | No | En paralelo con `TSK-02.1`, `TSK-02.3`, `TSK-03.3` |
| `TSK-02.1` | M1 | `HU-02` | Aron C. | 3h | `TSK-01.3` | 8 | 11 | 8 | 11 | **0h** | **SÍ** | En paralelo con `TSK-01.5`, `TSK-02.3`, `TSK-03.3` |
| `TSK-02.2` | M1 | `HU-02` | Aron C. | 4h | `TSK-02.1` | 11 | 15 | 11 | 15 | **0h** | **SÍ** | En paralelo con `TSK-03.2` y `TSK-04.3` |
| `TSK-02.3` | M1 | `HU-02` | Luis C. | 4h | `TSK-01.4`, `S0-03` | 8 | 12 | 11 | 15 | 3h | No | En paralelo con `TSK-02.1`, `TSK-01.5` |
| `TSK-02.4` | M1 | `HU-02` | Giorgini D. | 3h | `TSK-01.5`, `TSK-02.2`, `TSK-02.3` | 15 | 18 | 15 | 18 | **0h** | **SÍ** | En paralelo con `TSK-04.2`, `TSK-05.2` |
| `TSK-03.1` | M1 | `HU-03` | Aron C. | 3h | `TSK-01.2` | 3 | 6 | 8 | 11 | 5h | No | En paralelo con `TSK-01.3`, `TSK-01.4` |
| `TSK-03.2` | M1 | `HU-03` | Aron C. | 4h | `TSK-03.1`, `TSK-02.1` | 11 | 15 | 11 | 15 | **0h** | **SÍ** | En paralelo con `TSK-02.2` (co-dev posible) |
| `TSK-03.3` | M1 | `HU-03` | Luis C. | 3h | `TSK-01.4`, `S0-03` | 8 | 11 | 12 | 15 | 4h | No | En paralelo con `TSK-02.1`, `TSK-02.3` |
| `TSK-03.4` | M1 | `HU-03` | Giorgini D. | 2h | `TSK-02.4`, `TSK-03.2`, `TSK-03.3` | 18 | 20 | 18 | 20 | **0h** | **SÍ** | En paralelo con `TSK-04.2` |
| `TSK-04.1` | M1 | `HU-04` | Aron C. | 3h | `TSK-03.1` | 6 | 9 | 12 | 15 | 6h | No | En paralelo con `TSK-02.1`, `TSK-01.5` |
| `TSK-04.2` | M1 | `HU-04` | Aron C. | 5h | `TSK-04.1`, `TSK-03.2` | 15 | 20 | 15 | 20 | **0h** | **SÍ** | En paralelo con `TSK-02.4`, `TSK-03.4` |
| `TSK-04.3` | M1 | `HU-04` | Luis C. | 5h | `TSK-03.3` | 11 | 16 | 15 | 20 | 4h | No | En paralelo con `TSK-02.2`, `TSK-03.2`, `TSK-04.2` |
| `TSK-04.4` | M1 | `HU-04` | Giorgini D. | 3h | `TSK-03.4`, `TSK-04.2`, `TSK-04.3` | 20 | 23 | 20 | 23 | **0h** | **SÍ** | En paralelo con `TSK-05.1` |
| `TSK-05.1` | M1 | `HU-05` | Aron C. | 3h | `TSK-04.2` | 20 | 23 | 20 | 23 | **0h** | **SÍ** | En paralelo con `TSK-04.4` |
| `TSK-05.2` | M1 | `HU-05` | Luis C. | 3h | `TSK-04.3` | 16 | 19 | 20 | 23 | 4h | No | En paralelo con `TSK-02.4`, `TSK-04.2` |
| `TSK-05.3` | M1 | `HU-05` | Johan M. | 2h | `TSK-04.4`, `TSK-05.1`, `TSK-05.2` | 23 | 25 | 23 | 25 | **0h** | **SÍ** | **Compuerta de cierre Milestone M1** |
| `TSK-18.1` | M2 | `HU-18` | Aron C. | 3h | `TSK-05.3` | 25 | 28 | 25 | 28 | **0h** | **SÍ** | En paralelo con `TSK-06.1`, `TSK-06.3`, `TSK-18.3` |
| `TSK-18.2` | M2 | `HU-18` | Aron C. | 4h | `TSK-18.1` | 28 | 32 | 28 | 32 | **0h** | **SÍ** | En paralelo con `TSK-06.2`, `TSK-07.1`, `TSK-07.3` |
| `TSK-18.3` | M2 | `HU-18` | Luis C. | 3h | `TSK-05.3` | 25 | 28 | 32 | 35 | 7h | No | En paralelo con `TSK-18.1`, `TSK-06.1`, `TSK-06.3` |
| `TSK-18.4` | M2 | `HU-18` | Giorgini D. | 2h | `TSK-18.2`, `TSK-18.3` | 32 | 34 | 35 | 37 | 3h | No | En paralelo con `TSK-06.4`, `TSK-07.2`, `TSK-08.1` |
| `TSK-06.1` | M2 | `HU-06` | Aron C. | 3h | `TSK-05.3` | 25 | 28 | 25 | 28 | **0h** | **SÍ** | En paralelo con `TSK-18.1`, `TSK-18.3`, `TSK-06.3` |
| `TSK-06.2` | M2 | `HU-06` | Aron C. | 4h | `TSK-06.1` | 28 | 32 | 28 | 32 | **0h** | **SÍ** | En paralelo con `TSK-18.2`, `TSK-07.1`, `TSK-07.3` |
| `TSK-06.3` | M2 | `HU-06` | Luis C. | 4h | `TSK-05.3` | 25 | 29 | 29 | 33 | 4h | No | En paralelo con `TSK-18.1`, `TSK-06.1` |
| `TSK-06.4` | M2 | `HU-06` | Giorgini D. | 3h | `TSK-06.2`, `TSK-06.3` | 32 | 35 | 34 | 37 | 2h | No | En paralelo con `TSK-18.4`, `TSK-07.2`, `TSK-08.1` |
| `TSK-07.1` | M2 | `HU-07` | Aron C. | 3h | `TSK-18.1` | 28 | 31 | 29 | 32 | 1h | No | En paralelo con `TSK-18.2`, `TSK-06.2` |
| `TSK-07.2` | M2 | `HU-07` | Aron C. | 5h | `TSK-07.1`, `TSK-18.2`, `TSK-06.2` | 32 | 37 | 32 | 37 | **0h** | **SÍ** | En paralelo con `TSK-08.1`, `TSK-06.4`, `TSK-18.4` |
| `TSK-07.3` | M2 | `HU-07` | Luis C. | 4h | `TSK-06.3` | 29 | 33 | 33 | 37 | 4h | No | En paralelo con `TSK-07.2`, `TSK-08.2` |
| `TSK-07.4` | M2 | `HU-07` | Giorgini D. | 3h | `TSK-06.4`, `TSK-18.4`, `TSK-07.2`, `TSK-07.3` | 37 | 40 | 37 | 40 | **0h** | **SÍ** | Bloqueada hasta fin de Kardex BE+FE |
| `TSK-08.1` | M2 | `HU-08` | Aron C. | 4h | `TSK-06.2` | 32 | 36 | 36 | 40 | 4h | No | En paralelo con `TSK-07.2`, `TSK-07.4` |
| `TSK-08.2` | M2 | `HU-08` | Luis C. | 4h | `TSK-06.3` | 29 | 33 | 36 | 40 | 7h | No | En paralelo con `TSK-07.3`, `TSK-07.2` |
| `TSK-08.3` | M2 | `HU-08` | Johan M. | 3h | `TSK-07.4`, `TSK-08.1`, `TSK-08.2` | 40 | 43 | 40 | 43 | **0h** | **SÍ** | **Compuerta de cierre Milestone M2** |
| `TSK-09.1` | M3 | `HU-09` | Aron C. | 3h | `TSK-08.3` | 43 | 46 | 43 | 46 | **0h** | **SÍ** | En paralelo con `TSK-09.3` |
| `TSK-09.2` | M3 | `HU-09` | Aron C. | 5h | `TSK-09.1` | 46 | 51 | 46 | 51 | **0h** | **SÍ** | En paralelo con `TSK-09.3`, `TSK-10.2` |
| `TSK-09.3` | M3 | `HU-09` | Luis C. | 5h | `TSK-08.3` | 43 | 48 | 45 | 50 | 2h | No | En paralelo con `TSK-09.1`, `TSK-09.2` |
| `TSK-09.4` | M3 | `HU-09` | Giorgini D. | 4h | `TSK-09.2`, `TSK-09.3` | 51 | 55 | 53 | 57 | 2h | No | En paralelo con `TSK-10.1`, `TSK-11.2` |
| `TSK-10.1` | M3 | `HU-10` | Aron C. | 3h | `TSK-09.2` | 51 | 54 | 51 | 54 | **0h** | **SÍ** | En paralelo con `TSK-09.4`, `TSK-11.2` |
| `TSK-10.2` | M3 | `HU-10` | Luis C. | 4h | `TSK-09.3` | 48 | 52 | 50 | 54 | 2h | No | En paralelo con `TSK-09.2`, `TSK-10.1` |
| `TSK-10.3` | M3 | `HU-10` | Giorgini D. | 3h | `TSK-09.4`, `TSK-10.1`, `TSK-10.2` | 55 | 58 | 57 | 60 | 2h | No | En paralelo con `TSK-11.1`, `TSK-12.2` |
| `TSK-11.1` | M3 | `HU-11` | Aron C. | 4h | `TSK-10.1` | 54 | 58 | 54 | 58 | **0h** | **SÍ** | En paralelo con `TSK-10.3`, `TSK-11.2` |
| `TSK-11.2` | M3 | `HU-11` | Luis C. | 4h | `TSK-10.2` | 52 | 56 | 54 | 58 | 2h | No | En paralelo con `TSK-10.1`, `TSK-11.1` |
| `TSK-11.3` | M3 | `HU-11` | Giorgini D. | 2h | `TSK-10.3`, `TSK-11.1`, `TSK-11.2` | 58 | 60 | 60 | 62 | 2h | No | En paralelo con `TSK-12.1`, `TSK-12.2` |
| `TSK-12.1` | M3 | `HU-12` | Aron C. | 4h | `TSK-11.1` | 58 | 62 | 58 | 62 | **0h** | **SÍ** | En paralelo con `TSK-11.3`, `TSK-12.2` |
| `TSK-12.2` | M3 | `HU-12` | Luis C. | 4h | `TSK-11.2` | 56 | 60 | 58 | 62 | 2h | No | En paralelo con `TSK-10.3`, `TSK-12.1` |
| `TSK-12.3` | M3 | `HU-12` | Johan M. | 3h | `TSK-11.3`, `TSK-12.1`, `TSK-12.2` | 62 | 65 | 62 | 65 | **0h** | **SÍ** | **Compuerta de cierre Milestone M3** |
| `TSK-13.1` | M4 | `HU-13` | Aron C. | 4h | `TSK-12.3` | 65 | 69 | 65 | 69 | **0h** | **SÍ** | En paralelo con `TSK-15.1/15.2` y `TSK-17.1/17.3` |
| `TSK-13.2` | M4 | `HU-13` | Luis C. | 4h | `TSK-13.1` | 69 | 73 | 69 | 73 | **0h** | **SÍ** | En paralelo con `TSK-15.3`, `TSK-16.1`, `TSK-17.2` |
| `TSK-13.3` | M4 | `HU-13` | Giorgini D. | 3h | `TSK-13.2` | 73 | 76 | 74 | 77 | 1h | No | En paralelo con `TSK-14.1`, `TSK-16.2`, `TSK-17.4` |
| `TSK-14.1` | M4 | `HU-14` | Aron C. | 4h | `TSK-13.2` | 73 | 77 | 73 | 77 | **0h** | **SÍ** | En paralelo con `TSK-13.3`, `TSK-16.2`, `TSK-17.4` |
| `TSK-14.2` | M4 | `HU-14` | Giorgini D. | 3h | `TSK-13.3`, `TSK-14.1` | 77 | 80 | 77 | 80 | **0h** | **SÍ** | Bloqueante directo de `TSK-DP.1` |
| `TSK-15.1` | M4 | `HU-15` | Aron C. | 4h | `TSK-12.3` | 65 | 69 | 70 | 74 | 5h | No | Carril paralelo `HU-15..16` |
| `TSK-15.2` | M4 | `HU-15` | Luis C. | 5h | `TSK-12.3` | 65 | 70 | 69 | 74 | 4h | No | Carril paralelo `HU-15..16` |
| `TSK-15.3` | M4 | `HU-15` | Giorgini D. | 3h | `TSK-15.1`, `TSK-15.2` | 70 | 73 | 74 | 77 | 4h | No | Carril paralelo `HU-15..16` |
| `TSK-16.1` | M4 | `HU-16` | Luis C. | 3h | `TSK-15.2` | 70 | 73 | 74 | 77 | 4h | No | Carril paralelo `HU-15..16` |
| `TSK-16.2` | M4 | `HU-16` | Giorgini D. | 3h | `TSK-15.3`, `TSK-16.1` | 73 | 76 | 77 | 80 | 4h | No | Cierre carril `HU-15..16` |
| `TSK-17.1` | M4 | `HU-17` | Aron C. | 4h | `TSK-12.3` | 65 | 69 | 68 | 72 | 3h | No | Carril paralelo `HU-17` |
| `TSK-17.2` | M4 | `HU-17` | Aron C. | 5h | `TSK-17.1` | 69 | 74 | 72 | 77 | 3h | No | Carril paralelo `HU-17` |
| `TSK-17.3` | M4 | `HU-17` | Luis C. | 4h | `TSK-12.3` | 65 | 69 | 73 | 77 | 8h | No | Carril paralelo `HU-17` |
| `TSK-17.4` | M4 | `HU-17` | Giorgini D. | 3h | `TSK-17.2`, `TSK-17.3` | 74 | 77 | 77 | 80 | 3h | No | Cierre carril `HU-17` |
| `TSK-DP.1` | M4 | `1.3.3.8` | Aron C. | 4h | `TSK-14.2`, `TSK-16.2`, `TSK-17.4` | 80 | 84 | 80 | 84 | **0h** | **SÍ** | Converge todas las HUs de M4 |
| `TSK-DP.2` | M4 | `1.3.3.8` | Giorgini D. | 4h | `TSK-DP.1` | 84 | 88 | 84 | 88 | **0h** | **SÍ** | E2E + OWASP final sobre staging |
| `TSK-DP.3` | M4 | `1.3.3.8` | Johan M. | 6h | `TSK-DP.2` | 88 | 94 | 88 | 94 | **0h** | **SÍ** | **Compuerta de cierre Milestone M4 (`v2.0.0`)** |

---

## 🌊 4. Olas de Ejecución Paralela por Milestone (Sin Esperas Ociosas)

| Milestone | Ola | Issues Ejecutables en Paralelo (Mismo Instante) | Regla de Control |
|:---:|:---:|---|---|
| **M0** | Ola 0.1 | `S0-01` (Git/CI) ∥ `S0-02` (OpenAPI/Sanctum) ∥ `S0-03` (Wireframes) | Ninguna tiene dependencias previas. |
| **M0** | Ola 0.2 | `S0-04` (Monorepo + Docker + Sanctum migrations) | Arranca apenas cierren `S0-01` y `S0-02`. |
| **M1** | Ola 1.1 | `TSK-01.1` (Arquitectura BE/FE) ∥ `TSK-01.2` (BD Usuario/Local) | Ambas desbloqueadas al cerrar `S0-04`. |
| **M1** | Ola 1.2 | `TSK-01.3` (Auth Handler) ∥ `TSK-01.4` (`LoginView`) ∥ `TSK-03.1` (BD Catálogos) | Frontend usa mocks de `openapi.yaml`. |
| **M1** | Ola 1.3 | `TSK-02.1` (RBAC) ∥ `TSK-02.3` (`GestionUsuariosView`) ∥ `TSK-03.3` (UI Catálogos) ∥ `TSK-01.5` (QA `HU-01`) ∥ `TSK-04.1` (BD Productos/SKU) | 5 issues en paralelo sin bloqueos cruzados. |
| **M1** | Ola 1.4 | `TSK-02.2` (CRUD Usuarios) ∥ `TSK-03.2` (API Catálogos) ∥ `TSK-04.3` (`ProductoFormView`) | Co-desarrollo en `TSK-03.2` si hay carga alta. |
| **M1** | Ola 1.5 | `TSK-04.2` (Handler Prendas) ∥ `TSK-02.4` (QA `HU-02`) ∥ `TSK-05.2` (Modal Edición UI) | `TSK-03.4` corre inmediatamente tras `TSK-02.4`. |
| **M1** | Ola 1.6 | `TSK-05.1` (Actualizar Producto) ∥ `TSK-04.4` (QA `HU-04`) → `TSK-05.3` (**M1 Gate**) | Cierra Sprint 1 cuando `TSK-04.4`, `05.1` y `05.2` estén en `Done`. |
| **M2** | Ola 2.1 | `TSK-18.1` (BD Auditoría) ∥ `TSK-06.1` (Query Stock) ∥ `TSK-18.3` (`AuditoriaView`) ∥ `TSK-06.3` (UI Inventario) | Máximo paralelismo BE + FE al abrir Sprint 2. |
| **M2** | Ola 2.2 | `TSK-18.2` (Suscriptores) ∥ `TSK-06.2` (`GET /inventario`) ∥ `TSK-07.1` (BD Kardex) ∥ `TSK-07.3` (UI Kardex) ∥ `TSK-08.2` (UI Alertas) | 5 issues simultáneas. |
| **M2** | Ola 2.3 | `TSK-07.2` (Kardex Handler+Query) ∥ `TSK-08.1` (Alertas BE) ∥ `TSK-18.4` (QA `HU-18`) ∥ `TSK-06.4` (QA `HU-06`) | Converge en `TSK-07.4` → `TSK-08.3` (**M2 Gate**). |
| **M3** | Ola 3.1 | `TSK-09.1` (BD Ventas+`client_uuid`) ∥ `TSK-09.3` (`TerminalPosView`) | Backend y Frontend arrancan POS juntos. |
| **M3** | Ola 3.2..3.5 | Cadena Backend `09.2 → 10.1 → 11.1 → 12.1` ∥ Cadena Frontend `10.2 → 11.2 → 12.2` ∥ Cadena QA `09.4 → 10.3 → 11.3` → `TSK-12.3` (**M3 Gate**) | Flujo continuo en 3 carriles sincronizados. |
| **M4** | Ola 4.1 | `TSK-13.1` (`Offline PWA`, **Crítica**) ∥ `TSK-15.1` + `TSK-15.2` (`Catálogo Web`) ∥ `TSK-17.1` + `TSK-17.3` (`Reportes BI`) | 3 épicas completas ejecutándose al mismo tiempo. |
| **M4** | Ola 4.2..4.3 | `TSK-13.2 → TSK-14.1 → TSK-14.2` (**Crítica**) ∥ `TSK-15.3 + 16.1 → 16.2` ∥ `TSK-17.2 → 17.4` → `TSK-DP.1 → TSK-DP.2 → TSK-DP.3` (**M4 Gate**) | Convergencia final para liberación `v2.0.0-release`. |

---

## ⚙️ 5. Reglas Operativas Estrictas para GitHub Issues / Projects

1. **Etiquetas obligatorias en cada Issue:**
   - `milestone:M0..M4` (asignado al Milestone de GitHub correspondiente).
   - `module:m1-seguridad`, `module:m2-catalogo-inventario`, `module:m3-pos-offline`, `module:m4-reportes`, `module:m5-catalogo-web`, `module:devops`.
   - Prioridad CPM: `critical-path` (`Holgura = 0 h`) vs. `parallel-safe` (`Holgura > 0 h`).
2. **Bloqueo duro de flujo (`Blocked By`):** En la descripción de cada Issue en GitHub y en Linear se coloca `Blocked by #XX`. Ningún desarrollador abre rama efímera `feature/TSK-XX` ni PR antes de ver mergeadas sus predecesoras en el tronco oficial (`main`, o la rama de integración vigente según `ADR-0001`).
3. **Política de cuello de botella en Sprint 1:** Cuando existan tareas disponibles simultáneamente para **Aron C.**, siempre tiene prioridad absoluta la de **menor holgura (`Holgura = 0 h`)**: `TSK-01.1 → TSK-01.3 → TSK-02.1 → TSK-02.2 / TSK-03.2 → TSK-04.2 → TSK-05.1`. Giorgini D. apoya con pruebas unitarias tempranas en `TSK-03.1` y validación inmediata tras cada merge.
