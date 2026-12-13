# Diagramas de Secuencia Técnicos — SYSELL Web v2.0 (Doc. v2.2)

**Proyecto:** Sistema de Gestión Comercial — Tienda de Ropa para Varón (*Machi's*)  
**Estándar de Modelado:** UML 2.5 (PlantUML con estilo `strictuml`)  
**Cobertura:** 8 flujos transaccionales y de consulta alineados a Clean Architecture + CQRS, rutas `/api/v1/` y [`database/schema.sql`](../../database/schema.sql)  

---

## 📌 1. Catálogo de Diagramas de Secuencia

| Código | Diagrama de Secuencia | Caso de Uso | Requisitos Funcionales | Archivo Fuente PUML |
|:---:|---|:---:|:---:|---|
| **DS-01** | Autenticación Sanctum y Bloqueo al 3er Fallo | `CU-01`, `CU-03` | `RF-01` a `RF-06`, `RF-09` | [`codigo_puml/ds_01_autenticacion_sanctum.puml`](codigo_puml/ds_01_autenticacion_sanctum.puml) |
| **DS-02** | Registro de Prendas, Fotos HD y Variantes SKU | `CU-05`, `CU-07` | `RF-15`, `RF-19`, `RF-74` | [`codigo_puml/ds_02_registro_producto_variantes.puml`](codigo_puml/ds_02_registro_producto_variantes.puml) |
| **DS-03** | Transacción de Venta POS y Emisión de Ticket | `CU-08`, `CU-09` | `RF-21`, `RF-40` a `RF-50`, `RF-76` | [`codigo_puml/ds_03_transaccion_venta_pos.puml`](codigo_puml/ds_03_transaccion_venta_pos.puml) |
| **DS-04** | Ajuste de Inventario y Movimiento en Kardex | `CU-06` | `RF-20`, `RF-23` a `RF-25`, `RF-77` | [`codigo_puml/ds_04_ajuste_inventario_kardex.puml`](codigo_puml/ds_04_ajuste_inventario_kardex.puml) |
| **DS-05** | Generación y Exportación de Reportes de Ventas | `CU-13`, `CU-14` | `RF-56` a `RF-66` | [`codigo_puml/ds_05_generacion_reporte_ventas.puml`](codigo_puml/ds_05_generacion_reporte_ventas.puml) |
| **DS-06** | Gestión de Usuarios, Roles, Desbloqueo y Reset | `CU-02` | `RF-07`, `RF-08`, `RF-10` a `RF-14`, `RF-73` | [`codigo_puml/ds_06_gestion_usuarios.puml`](codigo_puml/ds_06_gestion_usuarios.puml) |
| **DS-07** | Consulta de Catálogo Digital Público y Stock | `CU-15` | `RF-67` a `RF-72` | [`codigo_puml/ds_07_catalogo_digital_publico.puml`](codigo_puml/ds_07_catalogo_digital_publico.puml) |
| **DS-08** | Anulación Supervisada y Reversión Atómica | `CU-12` | `RF-53`, `RF-20` | [`codigo_puml/ds_08_anulacion_venta.puml`](codigo_puml/ds_08_anulacion_venta.puml) |

---

## 🛠️ 2. Correcciones de Auditoría Aplicadas en v2.2

- **`DS-01`:** Corregido bug de evaluación izquierda-a-derecha en MySQL (bloqueo exacto al 3er fallo), migrado a `/api/v1/auth/login` con Laravel Sanctum dual e inserción obligatoria en `auditoria`.
- **`DS-02`:** Inserción normalizada en `imagenes_producto`, stock inicial real por local (`RF-19`), formato SKU `[CAT]-[MOD]-[COL]-[TAL]` y registro en `auditoria`.
- **`DS-03`:** Mitigación OWASP API3 (el servidor lee `precio_venta` y `precio_compra` desde BD, no del cliente), soporte de `descuento`, `monto_recibido`/`vuelto` y registro en `auditoria`.
- **`DS-04`:** Soporte de todos los tipos de `ajustes_inventario`, persistencia de `stock_anterior`/`stock_resultante` y auditoría.
- **`DS-05`:** Filtro obligatorio `WHERE v.estado = 'COMPLETADA'` para excluir ventas anuladas (`RF-56`, `RF-61`).
- **`DS-06`:** Columnas reales (`nombre_completo`, `documento_identidad`, `detalle_json`), rutas `/api/v1/usuarios/*`, hashing Bcrypt en capa PHP (no SQL) y middleware RBAC.
- **`DS-07`:** Columna real `inv.stock_actual`, proyección segura sin `precio_compra` (`RF-67`), consulta a `imagenes_producto`, índice `FULLTEXT` real y trazabilidad corregida (`RF-67..72`).
- **`DS-08`:** Reautenticación obligatoria de contraseña Admin (`RF-53`), bloqueo pesimista `FOR UPDATE` dentro de `START TRANSACTION` (previene TOCTOU), columnas reales (`anulado_por`, `anulado_en`, `stock_actual`, `detalle_json`) y contra-asiento `ANULACION_VENTA` en `ajustes_inventario`.

---

## 🎨 3. Regeneración de Imágenes PNG

> **Nota QA:** Las 8 imágenes en `imagenes_png/` (`ds_01_autenticacion_sanctum.png` a `ds_08_anulacion_venta.png`) han sido regeneradas mediante Docker (`plantuml/plantuml`) y se encuentran 100 % sincronizadas con sus fuentes `.puml`. Para regenerar todos los diagramas del repositorio desde cero ejecutar `./scripts/render_diagrams.sh`.

```bash
./scripts/render_diagrams.sh
```
