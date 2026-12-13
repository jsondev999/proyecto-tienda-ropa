# Épica 02: Catálogos Maestros Cerrados, Prendas y Variantes SKU

> **Módulo:** M2 — Gestión de Inventario  
> **Requisitos Trazables:** `RF-15` a `RF-17`, `RF-19`, `RF-26` a `RF-34`, `RF-39`, `RF-74` | `RNF-04`, `RNF-11`, `RNF-12`, `RNF-14`  
> **Casos de Uso:** `CU-05`, `CU-07` | **Diagrama:** `DS-02`  
> **Paquete EDT Relacionado:** `1.3.3.2 Catálogos Maestros Cerrados, Prendas y Variantes SKU`  

---

## Historia de Usuario: HU-03
### Título: Gestión de Catálogos Maestros Cerrados (Categorías, Marcas, Tallas, Colores)

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-03` |
| **Rol Principal** | Administrador |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 3 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 1 |
| **Requisitos Cubiertos** | `RF-26` a `RF-34`, `RF-74` |
| **Dependencias** | `HU-01`, `HU-02` |

### 1. Narrativa
```text
Como Administrador,
Quiero administrar los catálogos maestros cerrados de categorías, marcas, tallas y colores (con código HEX),
Para erradicar el ingreso de texto libre y garantizar integridad absoluta en el inventario y reportes.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Registro con unicidad estricta (`RF-26`, `RF-29`, `RF-31`, `RF-33`)
* **Dado** que el Administrador ingresa un nuevo registro maestro (ej. color `"Vino"` con `#5E1914`),
* **Cuando** guarda el registro,
* **Entonces** el sistema valida que el nombre no exista (insensible a mayúsculas) y lo habilita inmediatamente en los selectores cerrados de prendas (`RF-74`).

#### Escenario 2: Bloqueo de eliminación de categoría con prendas asociadas (`RF-28`)
* **Dado** que una categoría posee prendas vinculadas en `productos`,
* **Cuando** el Administrador solicita su eliminación física,
* **Entonces** el sistema rechaza la eliminación por integridad referencial (`ON DELETE RESTRICT`) e informa que debe desactivarse lógicamente (`activo = 0`) si desea ocultarse.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Dominio:** Entidades `Categoria`, `Marca`, `Talla`, `Color` (con validación regex `#RRGGBB`), `CatalogoMaestroRepositoryInterface`.
* **Aplicación:** `CrearCatalogoMaestroCommand`, `ActualizarCatalogoMaestroCommand`, `EliminarCatalogoMaestroCommand`, `ListarCatalogosMaestrosQuery`.
* **Infraestructura:** Tablas `categorias`, `marcas`, `tallas`, `colores` con `UNIQUE(nombre)` y `ON DELETE RESTRICT`.
* **Presentación:** Endpoints `/api/v1/catalogos/{tipo}` y pestañas de mantenimiento en React con color picker HEX.

---

## Historia de Usuario: HU-04
### Título: Registro de Prendas Base, Galería HD, Variantes SKU y Stock Inicial Multilocal

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-04` |
| **Rol Principal** | Administrador |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 8 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 1 |
| **Requisitos Cubiertos** | `RF-15`, `RF-17`, `RF-19` |
| **Dependencias** | `HU-03` |

### 1. Narrativa
```text
Como Administrador,
Quiero registrar prendas masculinas con fotos HD, matriz de variantes (talla/color/SKU) y stock inicial independiente para Local 1 y Local 2,
Para controlar cada combinación vendible de forma normalizada y sin duplicidades.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Alta atómica de prenda, galería HD, variantes y stock inicial (`RF-15`, `RF-19`)
* **Dado** que el Administrador selecciona categoría, marca, tallas y colores desde catálogos cerrados (`RF-74`), carga fotos HD (JPG/PNG/WEBP ≤ 2 MB) y define stock inicial para Local 1 y Local 2,
* **Cuando** envía `POST /api/v1/productos`,
* **Entonces** el sistema ejecuta una transacción ACID insertando en `productos`, `imagenes_producto` (`orden = 0` portada), `variantes_producto` con SKU `[CAT]-[MOD]-[COL]-[TAL]` y `inventario` indexado por `(local_id, variante_id)`, registrando `CREATE_PRODUCTO` en `auditoria`.

#### Escenario 2: Eliminación protegida por historial (`RF-17`)
* **Dado** que el Administrador solicita eliminar una prenda,
* **Cuando** tiene ventas históricas en `detalle_ventas`, el sistema aplica borrado lógico (`activo = 0`); si no tiene movimientos ni ventas, permite borrado físico en cascada sobre sus variantes e imágenes.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Dominio:** Agregado `Producto` (`precio_compra > 0`, `precio_venta > 0`), `VarianteProducto`, Value Object `Sku`, `ProductoRepositoryInterface`.
* **Aplicación:** `RegistrarProductoConVariantesCommand`, `EliminarProductoCommand`, `ObtenerProductoDetalleQuery`.
* **Infraestructura:** Tablas `productos`, `imagenes_producto`, `variantes_producto`, `inventario`, `auditoria` y `ImageStorageInterface`.
* **Presentación:** `POST /api/v1/productos`, `DELETE /api/v1/productos/{id}`, `ProductoFormView.tsx`.

---

## Historia de Usuario: HU-05
### Título: Edición de Prendas, Precios Oficiales y Filtro por Rango de Precio

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-05` |
| **Rol Principal** | Administrador / Vendedor (consulta) |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 3 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 1 |
| **Requisitos Cubiertos** | `RF-16`, `RF-39` |
| **Dependencias** | `HU-04` |

### 1. Narrativa
```text
Como Administrador,
Quiero actualizar la descripción, galería y precios (`precio_compra` y `precio_venta`) de una prenda base sin alterar los SKU existentes,
Para reflejar cambios tarifarios de inmediato en POS, filtros por rango de precio y catálogo web.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Actualización de precio de prenda con auditoría (`RF-16`)
* **Dado** que el Administrador edita una prenda registrada con `precio_venta > 0`,
* **Cuando** guarda mediante `PUT /api/v1/productos/{id}`,
* **Entonces** el nuevo precio se persiste en `productos.precio_venta` sin modificar los SKU en `variantes_producto`, se refleja al instante en POS y catálogo web y queda asentado en `auditoria`.

#### Escenario 2: Filtrado por rango de precio (`RF-39`)
* **Dado** que un usuario establece un rango mínimo y máximo (ej. S/ 50.00 a S/ 120.00),
* **Cuando** ejecuta la consulta de inventario,
* **Entonces** el sistema retorna solo prendas con `precio_venta BETWEEN min AND max` en `< 2 segundos`.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Dominio:** Value Object `Dinero` (positivo, 2 decimales).
* **Aplicación:** `ActualizarProductoCommand`, `BuscarInventarioQuery` (filtro `precio_min`, `precio_max`).
* **Infraestructura:** `productos` (`CHECK precio_compra > 0 AND precio_venta > 0`) y `auditoria`.
* **Presentación:** `PUT /api/v1/productos/{id}`, control de rango de precios en inventario.
