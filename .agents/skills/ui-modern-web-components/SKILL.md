---
name: ui-modern-web-components
description: Estándares modernos de componentes HTML/CSS/ARIA basados en Modern Web Guidance: modales nativos <dialog> con showModal y closedby, tablas semánticas responsivas con @container queries, pestañas accesibles, landmarks y gestión de foco.
---

# Componentes Web Modernos y Accesibles (Basado en Modern Web Guidance)

Aplica obligatoriamente estos patrones nativos al construir HTML, CSS, React o Tailwind en SYSELL Web:

## 1. Modales Nativos (`<dialog>`)

- Usa **`<dialog>` abierto con `showModal()`** para formularios modales, confirmaciones destructivas (anulación de venta) y detalles de prenda. Nunca uses `<div>` simulando modales ni bloquees scroll con `overflow: hidden` en `<body>`.
- **No añadas atributos redundantes:** `<dialog>` modal ya provee `role="dialog"`, `aria-modal` e inercia automática del fondo.
- **Nombre accesible obligatorio:** Usa `aria-labelledby` apuntando al `<h1>`/`<h2>` del modal.
- **Contención de scroll y cierre:**
  - Aplica `overscroll-behavior: contain;` en `dialog:modal` y `overflow: hidden; overscroll-behavior: contain;` en `dialog::backdrop`.
  - Usa `closedby="any"` en modales informativos/filtros con *fallback* por coordenadas (`getBoundingClientRect()`) en `pointerdown`/`pointerup` para navegadores sin `closedby` nativo. En confirmaciones destructivas (anular venta), usa `closedby="closerequest"` y coloca `autofocus` en el botón seguro (**Cancelar**).
  - Nunca fijes `display: flex/block` sin acotarlo a `dialog[open]`.

## 2. Tablas Semánticas Responsivas (`@container`)

- Envuelve cada tabla en `<div tabindex="0" role="region" aria-labelledby="..." class="table-wrapper">` con `container-type: inline-size;`.
- Usa `<table >` + `<caption>` (o título enlazado) + `<thead>` + `<th scope="col">` y `<th scope="row">`.
- Fija encabezados en desktop (`thead { position: sticky; inset-block-start: 0; }`).
- En anchos reducidos (`@container (width < 640px)`), oculta `thead` y apila cada `<tr>` como tarjeta legible inyectando etiquetas vía `td[data-label]::before { content: attr(data-label) ": "; }`.

## 3. Pestañas Accesibles (`role="tablist"`)

- Para cambiar vistas internas de catálogos o reportes (nunca para navegación entre páginas), usa botones `<button type="button" role="tab" aria-selected="true|false">` dentro de `<div role="tablist" aria-label="...">`.
- Mantén todas las pestañas en una sola fila (`overflow-x: auto` sin saltos de línea).
- **Indicador por forma, no solo por color:** Añade `border-block-end: 3px solid var(--brand-primary)` vía `::after` cuando `[aria-selected="true"]`.

## 4. Landmarks, Foco y Formularios

- Envuelve la interfaz en `<header>`, `<nav aria-label="...">`, `<main id="main-content">` (un único `<main>`) y `<aside>` o cajón móvil en pantallas pequeñas. Incluye un enlace *"Saltar al contenido principal"* (`skip-link`) visible al enfocar.
- Mantén `:focus-visible { outline: 3px solid var(--brand-primary); outline-offset: 2px; }` y tamaño mínimo táctil de **`24x24 px`** (`>= 44x44 px` en botones de Mostrador POS).
- Todo campo usa `<label for="...">` asociado explícitamente; nunca dependas del `placeholder` como etiqueta.
- Centraliza avisos de estado no intrusivos en una única región `<div aria-live="polite" aria-atomic="true">`.
