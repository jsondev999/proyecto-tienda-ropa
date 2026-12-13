---
name: ui-design-system-menswear
description: Design System visual y tokens Tailwind/CSS para SYSELL Web v2.0 (tienda de indumentaria masculina Machi's): paleta alabastro/carbón/azul sastrería, tipografía tabular, contraste WCAG 2.1 AA y regla estricta de cero botones de simulación en maquetas.
---

# Design System — SYSELL Web v2.0 (*Machi's*)

Usa esta skill como guía estética y de tokens cada vez que diseñes o construyas interfaces para el sistema de inventario, movimientos Kardex, mostrador POS y catálogo digital público de *Machi's*.

## 1. Identidad Visual y Paleta Oficial (WCAG 2.1 AA >= 4.5:1)

- **Lienzo / Fondo Base:** `#F7F6F2` (Alabastro sastrería — evita blancos clínicos duros y mantiene lectura prolongada sin fatiga).
- **Superficies y Tarjetas:** `#FFFFFF` con borde sutil `#E4E2DC` (`1px solid`).
- **Tinta Principal / Secundaria:** `#111827` (Carbón profundo para títulos, cifras y texto clave) y `#4B5563` (Gris pizarra para etiquetas secundarias).
- **Acento de Marca (Azul Sastrería):** `#0F3D5E` (`--brand-primary`), hover `#0A2B43` (`--brand-primary-hover`), tint suave `#EBF3F9`.
- **Semáforo de Stock y Estados Operativos (`RF-24`, `RF-25`, `RNF-07`):**
  - **Óptimo / Completado / Conectado:** Texto `#166534` sobre `#DCFCE7` (borde `#BBF7D0`).
  - **Stock Bajo / Offline Pendiente:** Texto `#92400E` sobre `#FEF3C7` (borde `#FDE68A`).
  - **Agotado (`0`) / Anulado / Bloqueado:** Texto `#991B1B` sobre `#FEE2E2` (borde `#FECACA`).
- **Regla de Color + Texto/Ícono (WCAG 1.4.1):** Nunca comuniques un estado solo con color; acompaña siempre con etiqueta textual explícita (`Óptimo`, `Stock Bajo`, `Agotado`, `ANULADA`, `COMPLETADA`) o ícono.

## 2. Tipografía y Cifras Tabulares

- **Títulos y Navegación:** `'Plus Jakarta Sans', system-ui, -apple-system, sans-serif` (pesos `600` y `700`).
- **Cuerpo, Tablas y Formularios:** `'Inter', system-ui, -apple-system, sans-serif` (`14px` base en tablas administrativas, `16px` en catálogo móvil).
- **Códigos SKU, Tickets y Precios:** `'JetBrains Mono', ui-monospace, monospace` + **`font-variant-numeric: tabular-nums;`** en todas las columnas numéricas (`stock`, `precio_venta`, `total`, `vuelto`) para alineación vertical perfecta.

## 3. Escala de Espaciado, Elevación y Bordes

- **Radio de esquinas:** `8px` en controles e inputs, `12px` en tarjetas y modales `<dialog>`, `9999px` en badges de estado y swatches de color.
- **Sombras:** Mínimas y funcionales (`0 1px 2px rgb(17 24 39 / 0.05)` en tarjetas; `0 20px 45px rgb(15 23 42 / 0.18)` únicamente en `<dialog>:modal`).
- **Densidad dual:**
  - *Vistas administrativas / POS:* Tablas limpias con alto aprovechamiento horizontal (`padding` de celda `10px 14px`) y barra de filtros en una línea.
  - *Catálogo público móvil:* Grilla aireada (`gap: 16px`–`24px`), tarjetas 3:4 y CTA táctil amplio sin ruido operativo ni precios de costo.

## 4. Regla Estricta de Fidelidad ("Cero Botones de Simulación")

- **PROHIBIDO** incluir barras de desarrollador o botones artificiales como *"Simular error"*, *"Simular modo offline"*, *"Cambiar rol rápido"* o *"Generar venta falsa"*.
- Toda transición de estado debe ocurrir por un **flujo real del dominio**:
  - Cambiar de `ADMINISTRADOR` a `VENDEDOR` ocurre mediante **Cerrar sesión → Iniciar sesión** con credenciales reales (`admin` / `vendedor1`).
  - Los bloqueos de cuenta (`RF-06`) ocurren tras 3 contraseñas erróneas reales; los cambios de stock ocurren al registrar ventas, anulaciones o movimientos en Kardex.
  - La navegación entre backoffice y cliente ocurre mediante los enlaces reales **"Catálogo Público"** y **"Acceso Personal"**.
