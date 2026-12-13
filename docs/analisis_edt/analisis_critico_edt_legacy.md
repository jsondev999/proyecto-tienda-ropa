# Análisis Crítico y Diagnóstico de la EDT (Legacy v1.0)
## Módulo de Desarrollo y Programación del Sistema

> **Proyecto:** SYSELL Web — Sistema de Gestión Comercial para Tienda de Ropa para Varón (*Machi's*)  
> **Documento Fuente:** `docs/legacy_v1.0/TRAJO FINAL II (ANALISIS DE SISTEMAS)).pdf` (Sección 1.1 Diagrama de EDT y 1.2 Diccionario de la EDT, Págs. 5–24)  
> **Área Evaluada:** Cuenta de Control `1.3.3. Programar el sistema` (Fase de Ejecución)  
> **Versión:** 2.2 (Reconciliada con 77 RFs Oficiales y 5 Módulos v2.0)  
> **Fecha:** Octubre 2026  
> **Equipo Evaluador:** Pollitos Design  

---

## 1. Contexto y Alcance del Análisis

En el antecedente *Trabajo Final II* (v1.0), la Estructura de Desglose del Trabajo (EDT / WBS) dividía el ciclo del proyecto en cinco fases clásicas del PMBOK (`1.1 Inicio`, `1.2 Planificación`, `1.3 Ejecución`, `1.4 Seguimiento`, `1.5 Cierre`), concentrando toda la construcción bajo la cuenta de control **`1.3.3. Programar el sistema`**.

Este diagnóstico evalúa críticamente dichos paquetes de trabajo legacy frente a la arquitectura actual de **SYSELL Web v2.0** (Híbrido RUP + Scrum, Clean Architecture + CQRS, 77 RFs, 14 RNFs y 17 tablas en MySQL 8.0).

---

## 2. Inventario de Paquetes de Trabajo Legacy en `1.3.3 Programar el sistema`

| Código en PDF | Nombre del Paquete en PDF | Duración Est. | Costo Est. | Responsable | Criterio de Aceptación Declarado |
|:---:|---|:---:|:---:|---|---|
| **1.3.1.1** *(error de codificación)* | Programar login | 8 días | S/. 150.00 | Johan Mamani | "Haya sido probado en diferentes escenarios de acceso" |
| **1.3.1.2** *(error de codificación)* | Programar módulo de inventario | 8 días | S/. 200.00 | Johan Mamani | "Se acepta cuando esté funcionando sin errores" |
| **1.3.1.3** *(error de codificación)* | Programar módulo de registro de ventas | 15 días | S/. 200.00 | Johan Mamani | "Se acepta cuando esté funcionando sin errores" |
| **1.3.1.4** *(error de codificación)* | Programar módulo de reporte de ventas | 14 días | S/. 200.00 | Johan Mamani | "Se acepta cuando los reportes de ventas se generen correctamente" |
| **1.3.1.5** *(error de codificación)* | Programar módulo de gestión de catálogo | 8 días | S/. 200.00 | Johan Mamani | "Se acepta cuando permita realizar las operaciones correspondientes sin errores" |

---

## 3. Diagnóstico Crítico: Deficiencias y Brechas Encontradas

1. **Error de codificación jerárquica PMBOK:** La cuenta padre era `1.3.3`, pero sus hijos llevaban prefijo `1.3.1.X` (perteneciente a *Analizar requerimientos*). Deben ser descendientes directos `1.3.3.1` a `1.3.3.8`.
2. **Enfoque monolítico en cascada por módulo:** Cada paquete repetía *"Diseñar BD → Programar → Probar"* de forma aislada, ignorando que la base de datos relacional es un modelo único en 3FN (17 tablas) y omitiendo las 4 capas de **Clean Architecture + CQRS**.
3. **Criterios de aceptación vagos y no verificables:** Expresiones como *"funcionando sin errores"* impiden la validación QA objetiva (IEEE 829 / Gherkin / DoD).
4. **Monopolio de asignación de roles:** Los 5 paquetes recaían sobre un único responsable (Johan Mamani), desconociendo la especialización real de los 4 integrantes definida en el [Working Agreement](../acuerdos/acuerdo_trabajo_equipo.md).
5. **Omisiones funcionales críticas frente a la especificación v2.0:**

| Capacidad Faltante en EDT Legacy | Impacto en el Negocio (*Machi's*) | Requisitos v2.0 Relacionados |
|---|---|---|
| **Seguridad RBAC, bloqueo y reseteo Admin** | Solo mencionaba "login"; faltaban roles estrictos, bloqueo al 3er fallo y gestión centralizada de claves. | `RF-06` a `RF-14`, `RF-73` |
| **Catálogos Maestros Cerrados y Variantes SKU** | Texto libre en tallas/colores/marcas corrompía el inventario y bloqueaba filtros confiables. | `RF-15`, `RF-26` a `RF-34`, `RF-74` |
| **Stock Multilocal, Kardex y Alertas de Reposición** | No diferenciaba Local 1 vs. Local 2 ni auditaba mermas o transferencias entre tiendas. | `RF-19` a `RF-25`, `RF-77` |
| **Pagos Mixtos, Tickets Internos sin SUNAT y Anulación** | No soportaba Efectivo + Yape/Plin, confundía boletas SUNAT y omitía la anulación supervisada. | `RF-44` a `RF-53`, `RF-76` |
| **Continuidad Operativa Offline y Sincronización** | Una caída de Internet detenía la atención en caja. | `RF-54`, `RF-55`, `RNF-09`, `RNF-10` |
| **Vitrina Web Pública con Stock por Local** | Los clientes no podían consultar fotos HD ni disponibilidad física en tiempo real. | `RF-67` a `RF-72` |
| **Auditoría Inmutable y Aseguramiento QA / DevOps** | Sin bitácora forense (`auditoria`), sin casos IEEE 829 ni despliegue reproducible Docker/CI. | `RNF-04`, `RNF-14`, `CP-01..77` |

---

## 4. Matriz Comparativa: EDT Legacy vs. EDT Optimizada v2.0

```text
+------------------------------------+      +---------------------------------------------------+
|       EDT LEGACY (V1.0)            |      |        EDT OPTIMIZADA SYSELL WEB (V2.0)           |
+------------------------------------+      +---------------------------------------------------+
| [1.3.1.1] Programar Login          | ---> | [1.3.3.1] Seguridad, Auth Sanctum, Usuarios & RBAC|
| [1.3.1.5] Programar Catálogo       | ---> | [1.3.3.2] Catálogos Maestros, Prendas & Variantes |
| [1.3.1.2] Programar Inventario     | ---> | [1.3.3.3] Stock Multilocal, Kardex & Alertas      |
| [1.3.1.3] Programar Registro Venta | ---> | [1.3.3.4] POS, Pagos Mixtos, Tickets & Anulación  |
|         (INEXISTENTE)              | ---> | [1.3.3.5] Resiliencia Offline POS & Sincronización|
|         (INEXISTENTE)              | ---> | [1.3.3.6] Catálogo Digital Web Público (Vitrina)  |
| [1.3.1.4] Programar Reportes Venta | ---> | [1.3.3.7] Analítica Gerencial, Rankings & Audit.  |
|         (INEXISTENTE)              | ---> | [1.3.3.8] QA IEEE 829, Docker & Integración CI/CD |
+------------------------------------+      +---------------------------------------------------+
```

---

## 5. Dictamen del Análisis

La cuenta de control `1.3.3` heredada es estructural y metodológicamente insuficiente. Su reestructuración en **8 paquetes de trabajo (`1.3.3.1` a `1.3.3.8`)**, completamente trazados a los **77 RFs (`RF-01` a `RF-77`)**, **14 RNFs (`RNF-01` a `RNF-14`)**, **7 Épicas (`EP-01` a `EP-07`)** y **18 Historias de Usuario (94 SP)** se formaliza en [`propuesta_edt_optimizada.md`](propuesta_edt_optimizada.md).
