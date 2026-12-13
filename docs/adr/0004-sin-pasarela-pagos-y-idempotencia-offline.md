# ADR-0004: Registro Declarativo de Pagos sin Pasarela, Idempotencia Offline y HTTP 409 Conflict

- **Estado:** Aceptado
- **Fecha:** 2026-12-12
- **Decisores:** Johan Mamani (Product Owner), Aron Cachicatari (Tech Lead)

## Contexto y Problema

*Machi's* es una tienda física de ropa masculina con 2 locales cuyo sistema controla mercadería, existencias, movimientos Kardex y ventas en mostrador. No realiza ventas e-commerce ni procesa pasarelas de pago bancarias. Adicionalmente, ante conflictos de negocio como stock insuficiente, la especificación previa devolvía `HTTP 400`, cuando REST/OpenAPI 3.1 exige distinguir errores de sintaxis (`400`/`422`) de conflictos de estado del recurso (`409`).

## Decisión

1. **Sin pasarela de pagos ni SUNAT (`RF-76`):** `pagos_venta` registra de forma declarativa los montos cobrados en caja (Efectivo, Yape, Plin, Tarjeta) y calcula `vuelto`, emitiendo tickets con leyenda `"Comprobante de Control Interno — Sin Valor Tributario"`. El catálogo público (`/api/v1/catalogo*`) es exclusivamente de consulta y omite por diseño `precio_compra`.
2. **Integridad de precios (OWASP API3):** `RegistrarVentaHandler` ignora cualquier precio enviado en el payload y lee `precio_venta` / `costo_unitario` directamente desde la fuente de datos.
3. **Concurrencia e Idempotencia:** Las transacciones en MySQL ejecutan `SELECT ... FOR UPDATE` sobre `inventario`; toda venta repetida con el mismo `client_uuid` devuelve de forma idempotente la venta original sin descontar stock dos veces.
4. **Semántica HTTP estricta:** Pago inconsistente responde `HTTP 422 Unprocessable Entity`; stock insuficiente o conflicto de estado responde **`HTTP 409 Conflict`**.

## Consecuencias

- Eliminación total de riesgos de Price Tampering, doble descuento en sincronización offline y confusión tributaria o de pagos online.
