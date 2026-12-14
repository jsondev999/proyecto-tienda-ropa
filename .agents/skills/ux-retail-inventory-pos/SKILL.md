---
name: ux-retail-inventory-pos
description: Reglas de experiencia de usuario (UX) específicas para SYSELL Web v2.0 (Machi's): visibilidad de stock multilocal L1/L2, trazabilidad Kardex de entradas/salidas, mostrador rápido sin pasarela de pago online y vitrina pública sin fuga de costos.
---

# UX de Dominio Retail — Inventario, Kardex, Mostrador y Catálogo Público

Esta skill garantiza que cada pantalla resuelva exactamente el negocio real de una tienda física de ropa para varón con dos locales en Tacna (*Local 1: Av. San Martín* y *Local 2: Av. Bolognesi*).

## 1. Inventario Multilocal y Movimientos Kardex (`RF-15..39`, `RF-74..77`)

- **Visibilidad inmediata para el dueño:** La tabla de inventario siempre muestra por separado **Stock Local 1**, **Stock Local 2**, **Total** y su estado semáforo (`Óptimo`, `Stock Bajo`, `Agotado`).
- **Listas cerradas estrictas (`RF-74`):** El registro de prendas y filtros usan únicamente selectores controlados (`Categoría`, `Marca`, `Talla`, `Color`, `Local`), nunca texto libre para atributos maestros. El código **SKU** (`[CAT]-[MOD]-[COL]-[TAL]`) se previsualiza automáticamente en tiempo real.
- **Kardex auditable:** Todo ingreso de mercadería nueva (`INGRESO`), merma (`SALIDA_MERMA`), corrección de conteo (`CORRECCION`) o traslado entre tiendas (`TRANSFERENCIA_SALIDA`/`ENTRADA`) exige **motivo mínimo de 10 caracteres** y muestra el trazado exacto `Stock Anterior → Variación → Stock Resultante`.
- **Alertas accionables (`RF-77`):** Si Local 1 tiene stock bajo o `0` y Local 2 tiene excedente, el panel muestra un botón directo **"Trasladar aquí"** que abre el formulario de Kardex pre-rellenado.

## 2. Mostrador POS y Registro Declarativo de Cobros (`RF-40..55`, `RF-76`)

- **Velocidad operativa (`RNF-05`):** Búsqueda instantánea por SKU/nombre en 1 clic para agregar al ticket, ajuste rápido `− / +` bloqueado por stock real del local activo, y confirmación en `<= 3` clics (`< 60 s`).
- **SIN Pasarela de Pagos Online:** El sistema **no procesa tarjetas por pasarela bancaria ni pasarelas e-commerce**. El modal de cobro permite registrar **de forma declarativa** uno o más medios internos (`Efectivo` con cálculo automático de vuelto `>= 0`, `Yape`, `Plin`, `Tarjeta Débito/Crédito` con número de operación referencial opcional).
- **Ticket Interno No Tributario (`RF-76`):** Toda venta genera correlativo `TICK-L{local}-XXXXXX` con leyenda obligatoria *"Comprobante de control interno — Sin validez tributaria ante SUNAT"* en vista previa térmica 80mm dentro de un `<dialog>` nativo; en la maquetación (`maquetacion/`) se evita disparar `window.print()` o enlaces externos (`wa.me`) para mantener toda la demostración visual contenida en la página.
- **Anulación supervisada (`RF-53`, `DS-08`):** Únicamente visible y ejecutable por `ADMINISTRADOR`; exige motivo obligatorio y confirmación de contraseña del Administrador antes de restituir stock y generar el asiento `ANULACION_VENTA`.

## 3. Catálogo Digital Público (`RF-67..72`)

- **Cero fuga de costos (`OWASP API3`):** El catálogo público **jamás** renderiza `precio_compra`, márgenes ni bitácoras internas.
- **Cero carrito e-commerce / checkout:** Muestra prendas con previsualización en color HEX real seleccionable en vivo, `precio_venta`, descripción y **disponibilidad física por tienda** (*"Disponible en Local 1: X u. / Local 2: Y u."* o *"Temporalmente Agotado"*), más tarjeta informativa de contacto/horarios de ambas sedes dentro del propio modal de detalle (sin enlaces `wa.me` ni descargas en `maquetacion/`).
