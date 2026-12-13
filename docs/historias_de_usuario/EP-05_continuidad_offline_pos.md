# Épica 05: Continuidad Operativa POS (Modo Offline y Sincronización por Lotes)

> **Módulo:** M3 — Registro y Gestión de Ventas (Resiliencia en Caja)  
> **Requisitos Trazables:** `RF-54`, `RF-55` | `RNF-09`, `RNF-10`, `RNF-14`  
> **Caso de Uso:** `CU-10`  
> **Paquete EDT Relacionado:** `1.3.3.5 Resiliencia Offline POS (IndexedDB) y Sincronización`  
> **Nota de Alcance v2.0:** La gestión formal de turnos de apertura/cierre de caja chica y arqueos ciegos (tablas `turnos_caja` y `movimientos_caja`) queda planificada en el **Roadmap Fase 2 (v2.1)** para mantener trazabilidad 100% exacta con los 77 RFs y las 17 tablas de `database/schema.sql`.

---

## Historia de Usuario: HU-13
### Título: Operación de Ventas POS en Modo Offline (IndexedDB / PWA)

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-13` |
| **Rol Principal** | Vendedor |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 5 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 4 |
| **Requisitos Cubiertos** | `RF-54` |
| **Dependencias** | `HU-09`, `HU-10`, `HU-11` |

### 1. Narrativa
```text
Como Vendedor en mostrador,
Quiero continuar registrando ventas y emitiendo tickets provisionales cuando falle la conexión a Internet,
Para no interrumpir la atención comercial física en los locales de Machi's.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Conmutación automática a Modo Offline (`RF-54`, `RNF-09`)
* **Dado** que el terminal POS cuenta con el catálogo del día cacheado vía Service Worker / IndexedDB y se pierde la conexión de red,
* **Cuando** el Vendedor inicia y confirma una venta,
* **Entonces** la interfaz muestra una insignia amarilla `"Modo Offline — Pendiente de sincronización"`, guarda la transacción íntegra en IndexedDB (`sincronizado_nube = 0`), descuenta stock local provisional y emite un ticket provisional diferenciado (`OFF-L1-...`).

#### Escenario 2: Persistencia ante recarga accidental del navegador
* **Dado** que existen ventas pendientes en la cola local IndexedDB,
* **Cuando** se recarga la pestaña o se reinicia el navegador sin Internet,
* **Entonces** las ventas encoladas permanecen intactas y visibles en el contador de pendientes.

### 3. Desglose Técnico (React 18 / TypeScript PWA)
* **Frontend Infrastructure:** Service Worker (Workbox / Vite PWA), repositorio local IndexedDB (`offlineSalesStore.ts`), caché de catálogo diario.
* **Frontend Presentation:** Indicador de estado de conectividad y visor de cola de ventas offline.

---

## Historia de Usuario: HU-14
### Título: Sincronización Automática por Lotes y Alertas de Discrepancia

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-14` |
| **Rol Principal** | Sistema / Vendedor / Administrador |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 3 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 4 |
| **Requisitos Cubiertos** | `RF-55` |
| **Dependencias** | `HU-13` |

### 1. Narrativa
```text
Como Vendedor y Administrador,
Quiero que las ventas almacenadas offline se sincronicen automáticamente en el servidor al volver Internet de forma ordenada e idempotente,
Para consolidar el inventario real sin duplicados ni pérdida de transacciones.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Sincronización automática e idempotente (`RF-55`, `RNF-10`)
* **Dado** que existen ventas encoladas en IndexedDB con identificador cliente único (`client_uuid`),
* **Cuando** se restablece la conexión a Internet,
* **Entonces** el cliente envía el lote a `POST /api/v1/ventas/sincronizar-lote` usando el Personal Access Token de Sanctum, el servidor asigna correlativos definitivos `TICK-L{local}-XXXXXX`, marca `sincronizado_nube = 1`, consolida stock y limpia la cola local sin duplicar ventas si la petición se reintenta.

#### Escenario 2: Manejo de conflicto de stock concurrente (`CU-10 A1`)
* **Dado** que durante el corte una variante fue vendida también en otro canal agotando existencias reales,
* **Cuando** se procesa el lote offline,
* **Entonces** el servidor aplica *clamping* no negativo en inventario (`stock_actual = GREATEST(0, stock_actual - cantidad)` cumpliendo `chk_inventario_stock_no_negativo` `>= 0`), persiste la venta con `client_uuid` para no perder trazabilidad comercial e inserta un evento `OFFLINE_STOCK_CONFLICT` en `auditoria` registrando `deficit_unidades` para regularización inmediata del Administrador.

### 3. Desglose Técnico (PHP 8.2 / Laravel + React PWA)
* **Aplicación:** `SincronizarVentasOfflineCommand` / `SincronizarVentasOfflineHandler` (idempotente).
* **Infraestructura:** Endpoint `POST /api/v1/ventas/sincronizar-lote`, tablas `ventas`, `detalle_ventas`, `pagos_venta`, `inventario`, `auditoria`.
* **Presentación:** Sync Worker en background con estados visibles (`Pendiente`, `Sincronizando`, `Sincronizado`).
