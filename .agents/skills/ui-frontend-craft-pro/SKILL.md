---
name: ui-frontend-craft-pro
description: Skill curada de creación web profesional para SYSELL Web v2.0 basada en los repositorios anthropics/skills (frontend-design), vercel-labs/agent-skills (web-design-guidelines), pbakaus/impeccable, jakubkrehel/skills y Modern Web Guidance. Define dirección visual editorial/operativa anti-"AI slop", accesibilidad, micro-interacciones GPU y regla estricta de cero botones muertos o interacciones externas en maquetas.
---

# Frontend Craft Pro — Estándar Web Moderno para SYSELL Web v2.0 (*Machi's*)

Esta skill sintetiza las mejores prácticas de los principales repositorios open-source de ingeniería frontend y diseño de interfaces, adaptadas al dominio retail masculino de *Machi's*.

## 1. Fuentes y Repositorios de Referencia

1. **`anthropics/skills` (`frontend-design`):**
   - Dirección estética intencional y cohesión editorial en lugar de plantillas genéricas.
   - Uso deliberado de pares tipográficos (`Plus Jakarta Sans` + `Inter` + `JetBrains Mono`) con escala jerárquica clara.
2. **`vercel-labs/agent-skills` (`web-design-guidelines`):**
   - Auditoría rigurosa de accesibilidad (HTML semántico, `aria-label`/`aria-current`, foco visible de alto contraste, contraste WCAG 2.1 AA).
   - Tipografía de precisión: puntuación tipográfica correcta (`—`, `…`, `“ ”`), `font-variant-numeric: tabular-nums` en precios/stock/KPIs, longitud legible en bloques de texto.
   - Cuadrícula base de **8 pt** (`4px`/`8px`/`16px`/`24px`/`32px`), targets táctiles mínimos (`>= 44×44 px` en POS/móvil) y soporte `@media (prefers-reduced-motion: reduce)`.
3. **`pbakaus/impeccable` (`frontend-design`):**
   - **Anti-patrones prohibidos ("AI slop"):**
     - Prohibido gradientes morados/neón o brillos artificiales.
     - Prohibido anidar tarjetas dentro de tarjetas sin jerarquía estructural.
     - Prohibido colocar un cuadro de ícono genérico repetido sobre cada tarjeta o título KPI.
     - Prohibido negro `#000000` y blanco `#FFFFFF` puros sin matiz cálido/frío consistente; priorizar neutros tintados coherentes con la paleta sastrería (`#F7F6F2` alabastro cálido, `#111827` carbón, `#0F3D5E` azul sastrería, `#9A6B2F` bronce sastrería).
   - **Ambición visual escalonada por superficie:**
     - *Vitrina Pública y Login:* Estética editorial masculina de sastrería (*lookbook* limpio, aireado, tipografía firme, cero ruido de backoffice).
     - *Backoffice y Mostrador POS:* Precisión operativa de alta escaneabilidad, densidad controlada y retroalimentación inmediata sin adornos que distraigan.
4. **`jakubkrehel/skills` + Modern Web Guidance:**
   - Transiciones y micro-interacciones únicamente sobre propiedades de compositor (`transform`, `opacity`) y nunca `transition: all`.
   - Modales nativos `<dialog>` abiertos con `showModal()`, atributo `closedby="any"` (`closerequest` en destructivos) + *fallback* obligatorio de light-dismiss por coordenadas `getBoundingClientRect()` y `overscroll-behavior: contain`.
   - Bloques nativos `<details>` / `<summary>` para información secundaria colapsable sin saturar la pantalla principal.

## 2. Regla Estricta de Fidelidad Interna (Cero Botones Muertos / Cero Interacciones Externas)

En toda la maquetación visual interactiva (`maquetacion/`):

1. **Todo botón o enlace visible debe funcionar dentro de la propia página:** Prohibido incluir botones decorativos, enlaces `href="#"`, alertas del navegador (`alert()`, `confirm()`) o barras de simulación artificial.
2. **Prohibidas las salidas externas en la maqueta:** No disparar `https://wa.me/...`, `mailto:`, `target="_blank"`, `window.open()`, `window.print()` ni descargas automáticas (`a.download`). Toda acción de revisión (p. ej., detalle de prenda por color HEX, ticket interno 80mm, vista previa de reporte ejecutivo o reseteo de clave) ocurre dentro de vistas o modales `<dialog>` fieles en la propia interfaz.
3. **Respeto estricto al dominio sin fuga de datos:** La vitrina pública jamás muestra `precio_compra`, márgenes ni bitácoras internas, y el mostrador POS modela cobros declarativos internos sin pasarela bancaria online.

## 3. Estándares de Design Engineering (`vercel/geist`, `vercel/components.build`, `shadcn/ui`, `radix-ui/primitives`, Emil Kowalski, Jakub Krehel y Refactoring UI)

1. **Profundidad honesta (Bordes vs. Sombras):**
   - Los bordes `1px` comunican estructura; las sombras multicapa sutiles comunican elevación. Prohibido bordes superiores gruesos (`border-top: 3px`) que se pellizcan en esquinas redondeadas o *ghost cards* con borde fuerte + sombra difusa exagerada.
   - Mantener `border: 1px solid transparent` cuando se usen sombras sin borde visible para preservar legibilidad en modo High Contrast / *forced-colors*.
2. **Radios concéntricos y alineación óptica:**
   - Calcular radios anidados mediante `outerRadius = innerRadius + padding` (ej. tarjeta `14px` con imagen/bloque interno `8px`) para evitar esquinas pellizcadas.
   - Alinear íconos SVG ópticamente respecto a etiquetas tipográficas (`16px`/`18px`, `stroke-width: 1.75–1.8`).
3. **Listas divididas limpias (cero *card-in-card*):**
   - Dentro de tarjetas de alertas, movimientos o presets, separar filas mediante `border-bottom: 1px solid var(--border-subtle)` y una grilla de 2 columnas (`minmax(0, 1fr) auto`) que colapse sin recortes en móvil, nunca cajas redondeadas anidadas dentro de otra tarjeta.
4. **Gráficos de proporción fieles:**
   - Las comparativas de dos partes (`Local 1 vs Local 2`) deben usar una barra apilada proporcional real (`100 %` = L1 + L2) en lugar de barras normalizadas contra el máximo que distorsionan porcentajes.
5. **Estado en URL y apertura dual (`file://` + HTTP):**
   - Sincronizar la ruta activa mediante `location.hash` (`#dashboard`, `#pos`, `#catalogo`, `#login`, etc.) con `hashchange` para soportar navegación Atrás/Adelante y recargas, respetando siempre guardias RBAC.
   - Cargar el script principal con `<script defer src="app.js">` encapsulado en un IIFE (`'use strict'`) para que funcione sin errores CORS incluso al abrir `index.html` directamente por `file://`.

## 4. Gate Obligatorio de Auditoría Visual y Funcional en Chrome Headless

Toda mejora visual sobre `maquetacion/` debe certificarse en navegador real antes del commit final:
1. Capturar y revisar visualmente escritorio (`1440×900`) y móvil (`390×844`) verificando que no haya botones móviles visibles en desktop (`.btn.menu-toggle` oculto en `>= 960px`), ni elementos cortados.
2. Confirmar `document.documentElement.scrollWidth <= window.innerWidth` en **Dashboard, POS, Inventario, Reportes, Catálogo Público y Login** (`0` desbordamiento horizontal).
3. Verificar `0` `console.error` / `pageerror` y probar flujos reales de punta a punta (filtros, cobro POS + ticket `RF-76`, presets y vista previa de reporte, reseteo de clave `RF-73`, swatches en vitrina pública sin `precio_compra`, bloqueo al 3.er fallo `RF-06`).
