# Épica 06: Catálogo Digital Web Público y Visibilidad Comercial

> **Módulo:** M5 — Catálogo Digital Web Público  
> **Requisitos Trazables:** `RF-67` a `RF-72` | `RNF-05`, `RNF-06`, `RNF-11`, `RNF-12`, `RNF-13`, `RNF-14`  
> **Caso de Uso:** `CU-15` | **Diagrama:** `DS-07`  
> **Paquete EDT Relacionado:** `1.3.3.6 Catálogo Digital Web Público y Disponibilidad por Tienda`  
> **Nota de Alcance v2.0:** Un directorio CRM independiente de clientes y proveedores (tablas `clientes`, `proveedores`, `ordenes_compra`) queda planificado en el **Roadmap Fase 2 (v2.1)** para mantener trazabilidad exacta al 100% con los 77 RFs y las 17 tablas de `database/schema.sql`.

---

## Historia de Usuario: HU-15
### Título: Catálogo Digital Público Responsivo sin Login, Filtros Dinámicos y Galería HD

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-15` |
| **Rol Principal** | Cliente (Visitante Web) |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 5 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 4 |
| **Requisitos Cubiertos** | `RF-67`, `RF-68`, `RF-69`, `RF-72` |
| **Dependencias** | `HU-04`, `HU-06` |

### 1. Narrativa
```text
Como Cliente final (visitante web),
Quiero explorar las prendas disponibles de Machi's sin crear cuenta, filtrar por categoría/talla/color y ver fotos en alta definición desde mi celular o PC,
Para decidir qué prendas comprar antes de visitar la tienda física.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Navegación pública segura sin exposición de costos (`RF-67`, `DS-07`)
* **Dado** un visitante sin sesión ingresando a la portada web pública,
* **Cuando** el cliente consume `GET /api/v1/catalogo`,
* **Entonces** se despliega la grilla responsiva Mobile-first (`360 px+`, LCP `< 2.5 s`) mostrando únicamente `precio_venta`, portada desde `imagenes_producto`, categoría y marca, **sin exponer nunca `precio_compra`** ni datos internos.

#### Escenario 2: Filtros multicriterio y búsqueda predictiva FULLTEXT (`RF-68`)
* **Dado** que el visitante combina categoría, talla, color y búsqueda textual,
* **Cuando** consulta `/api/v1/catalogo` o `/api/v1/catalogo/buscar`,
* **Entonces** los resultados se actualizan dinámicamente en `< 2 segundos` utilizando el índice `FULLTEXT (nombre, descripcion)` de `productos`.

#### Escenario 3: Ficha de prenda con galería HD (`RF-69`)
* **Dado** que el visitante selecciona una prenda,
* **Cuando** accede a `GET /api/v1/catalogo/{producto_id}`,
* **Entonces** se abre la ficha técnica con todas las fotos ordenadas de `imagenes_producto`, zoom interactivo, descripción y precio público.

### 3. Desglose Técnico (PHP 8.2 / Laravel + React 18 / Tailwind CSS)
* **Aplicación:** `ListarCatalogoPublicoQuery`, `ObtenerFichaPrendaPublicaQuery`, `BuscarCatalogoPredictivoQuery` (DTOs públicos estrictos).
* **Infraestructura:** Rutas públicas sin middleware Auth (`/api/v1/catalogo/*`), lazy loading de imágenes HD.
* **Presentación:** `CatalogoPublicoView.tsx`, `FichaPrendaModal.tsx` (Mobile-first).

---

## Historia de Usuario: HU-16
### Título: Disponibilidad Física por Tienda, Mapa de Locales y Difusión WhatsApp

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-16` |
| **Rol Principal** | Cliente (Visitante Web) |
| **Prioridad MoSCoW** | **COULD HAVE** |
| **Estimación** | 3 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 4 |
| **Requisitos Cubiertos** | `RF-70`, `RF-71` |
| **Dependencias** | `HU-15` |

### 1. Narrativa
```text
Como Cliente final,
Quiero ver en cuál de los dos locales físicos está disponible la talla/color que busco, ubicar la tienda en el mapa y compartir la prenda por WhatsApp,
Para acudir directamente al local correcto o consultar con un amigo antes de comprar.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Disponibilidad en tiempo real por sucursal (`RF-70`)
* **Dado** que el visitante consulta la ficha de una prenda,
* **Cuando** selecciona talla y color,
* **Entonces** el sistema consulta `inventario.stock_actual` por `local_id` e indica disponibilidad diferenciada en **Local Principal (Av. San Martín)** y **Sucursal Mall (Av. Bolognesi)**, o `"Temporalmente Agotado"` si ambos están en 0.

#### Escenario 2: Compartir ficha con OpenGraph y mapa de locales (`RF-71`, `CU-15 A2`)
* **Dado** que el visitante pulsa "Compartir por WhatsApp" o "Nuestras Tiendas",
* **Cuando** ejecuta la acción,
* **Entonces** se genera un enlace con metadatos OpenGraph (título, foto portada y precio) para WhatsApp o se muestran las coordenadas (`locales.latitud`, `locales.longitud`), direcciones y teléfonos de ambas tiendas.

### 3. Desglose Técnico (PHP 8.2 / Laravel + React 18)
* **Infraestructura:** Consultas sobre `inventario` y `locales`; meta tags OpenGraph dinámicos.
* **Presentación:** Indicador de stock por tienda, botón WhatsApp Share y mapa interactivo (Leaflet/OpenStreetMap o Google Maps embed).
