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
