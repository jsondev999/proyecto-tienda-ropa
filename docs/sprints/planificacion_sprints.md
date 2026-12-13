# Planificación Maestra de Sprints — SYSELL Web (4 Sprints Semanales)

> **Proyecto:** SYSELL Web — Sistema de Gestión Comercial para Tienda de Ropa para Varón (*Machi's*)  
> **Metodología:** Híbrida RUP + Scrum (Clean Architecture + CQRS)  
> **Horizonte Temporal:** Sprint 0 de preparación (3 días) + 4 Sprints semanales de 7 días (28 días calendario de construcción)  
> **Capacidad Total:** 94 Story Points (18 HUs en escala Fibonacci, 65 tareas técnicas = 234 horas)  
> **Ruta Crítica (CPM) y Dependencias Estrictas:** Ver grafo DAG de 69 issues, ruta crítica (`60 SP` / `94 h` netas) y olas paralelas en [`ruta_critica_y_dependencias.md`](ruta_critica_y_dependencias.md)  
> **Estado Actual del Repositorio:** Fase de Especificación y Diseño completada (Fase de Construcción de código pendiente de inicio en Sprint 0/1)  
> **Fecha de Actualización:** Octubre 2026  

---

## 1. Calendario General y Sincronización RUP + Scrum

```text
Pre-Sprint (3d)   Semana 1 (Días 1–7)     Semana 2 (Días 8–14)      Semana 3 (Días 15–21)    Semana 4 (Días 22–28)
[ Sprint 0 ] ---> [    SPRINT 1    ] ---> [     SPRINT 2     ] ---> [     SPRINT 3     ] ---> [     SPRINT 4     ]
 INICIO            ELABORACIÓN             CONSTRUCCIÓN I            CONSTRUCCIÓN II           TRANSICIÓN
 Visión, 77 RFs    Auth, RBAC, Catálogos   Stock, Kardex, Alertas    POS, Pagos Mixtos,        Offline POS, Web Pública,
 y BD Docker       y Prendas/Variantes     y Auditoría Inmutable     Tickets y Anulación       Reportes y Cierre UAT
 (Preparación)     24 SP (5 HUs, 20 TSK)   23 SP (4 HUs, 15 TSK)     23 SP (4 HUs, 13 TSK)     24 SP (5 HUs, 17 TSK)
```

---

## 2. Sprint 1: Cimientos, Seguridad RBAC y Catálogo de Prendas (24 SP)
* **Duración:** Semana 1 (Días 1 al 7) | **Fase RUP:** Elaboración  
* **Historias Asignadas:** `HU-01` (5 SP), `HU-02` (5 SP), `HU-03` (3 SP), `HU-04` (8 SP), `HU-05` (3 SP)  
* **Tareas Técnicas:** `TSK-01.1` a `TSK-05.3` (**20 tareas / 68 horas** — ver detalle en [`matriz_tasks_sprint_backlog.md`](../historias_de_usuario/matriz_tasks_sprint_backlog.md))

### 2.1. Sprint Goal
> *"Establecer la arquitectura base PHP 8.2/Laravel + React 18/TS sobre MySQL 8.0 en Docker, habilitando autenticación Laravel Sanctum con bloqueo al 3er fallo, RBAC, catálogos maestros cerrados y registro de prendas con fotos HD, variantes SKU y precios."*

### 2.2. Entregable Funcional Esperado
* Autenticación segura con bloqueo al 3er fallo y gestión centralizada de usuarios/roles (`CU-01`, `CU-02`, `CU-03`).
* Catálogos maestros cerrados sin texto libre (`CU-07`) y CRUD de prendas con variantes SKU, galería HD y stock inicial por local (`CU-05`).

---

## 3. Sprint 2: Inventario Multilocal, Kardex, Alertas y Auditoría (23 SP)
* **Duración:** Semana 2 (Días 8 al 14) | **Fase RUP:** Construcción I  
* **Historias Asignadas:** `HU-18` (5 SP), `HU-06` (5 SP), `HU-07` (8 SP), `HU-08` (5 SP)  
* **Tareas Técnicas:** `TSK-18.1` a `TSK-08.3` (**15 tareas / 52 horas**)

### 3.1. Sprint Goal
> *"Habilitar la bitácora inmutable de auditoría (`auditoria`), la consulta multilocal de stock con filtros combinables `< 2 s`, el Kardex transaccional de ajustes/transferencias (`ajustes_inventario`) y las alertas automáticas de reposición entre Local 1 y Local 2."*

### 3.2. Entregable Funcional Esperado
* Visor de auditoría `INSERT ONLY` operativo (`RNF-04`).
* Consulta multilocal con búsqueda predictiva, Kardex con `stock_anterior`/`stock_resultante` y panel de alertas de stock crítico (`CU-04`, `CU-06`).

---

## 4. Sprint 3: Terminal POS, Pagos Mixtos, Tickets Internos y Anulación (23 SP)
* **Duración:** Semana 3 (Días 15 al 21) | **Fase RUP:** Construcción II  
* **Historias Asignadas:** `HU-09` (8 SP), `HU-10` (5 SP), `HU-11` (5 SP), `HU-12` (5 SP)  
* **Tareas Técnicas:** `TSK-09.1` a `TSK-12.3` (**13 tareas / 48 horas**)

### 4.1. Sprint Goal
> *"Construir el flujo completo de ventas en mostrador (POS): carrito con descuentos y precios calculados en servidor, cobro multitendencia (Efectivo con vuelto, Yape, Plin, Tarjetas), emisión de tickets internos sin SUNAT y anulación supervisada con reautenticación del Administrador."*

### 4.2. Entregable Funcional Esperado
* Terminal POS transaccional ACID con bloqueo pesimista `FOR UPDATE` (`CU-08`).
* Impresión térmica 80mm/PDF y envío WhatsApp de tickets internos (`CU-09`), historial por local (`CU-11`) y anulación con restitución atómica (`CU-12`).

---

## 5. Sprint 4: Modo Offline POS, Catálogo Web Público, Analítica y Despliegue (24 SP)
* **Duración:** Semana 4 (Días 22 al 28) | **Fase RUP:** Transición  
* **Historias Asignadas:** `HU-13` (5 SP), `HU-14` (3 SP), `HU-15` (5 SP), `HU-16` (3 SP), `HU-17` (8 SP) + Cierre QA/DevOps (`1.3.3.8`)  
* **Tareas Técnicas:** `TSK-13.1` a `TSK-DP.3` (**17 tareas / 66 horas**)

### 5.1. Sprint Goal
> *"Completar la resiliencia offline del POS con sincronización por lotes, publicar la vitrina digital responsiva sin login con stock físico por tienda, entregar los reportes gerenciales PDF/Excel y certificar el despliegue reproducible con pruebas E2E/UAT."*

### 5.2. Entregable Funcional Esperado
* Operación POS offline con IndexedDB y sincronización automática al reconectar (`CU-10`).
* Catálogo público responsive sin fuga de costos (`CU-15`) y dashboard gerencial con rankings y exportación PDF/Excel (`CU-13`, `CU-14`).
* Suite IEEE 829 (`CP-01..77` + `CP-NF-01..14`) ejecutada, UAT aprobada y despliegue etiquetado como `v2.0.0-release`.
