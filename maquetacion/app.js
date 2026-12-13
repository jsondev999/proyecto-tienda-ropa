// SYSELL Web v2.0 — Machi's (Maquetación Interactiva Fiel sin Botones de Simulación)
// Datos y reglas alineadas a database/schema.sql, database/seeds.sql y docs/api/openapi.yaml

const state = {
  route: 'dashboard', // dashboard | inventario | kardex | pos | ventas | catalogos | reportes | auditoria | usuarios | catalogo | login
  currentUserId: 1,   // Inicia autenticado como Administrador General (admin)
  activeLocalId: 1,   // Local 1: Av. San Martín 450
  activeCatalogTab: 'categorias',
  selectedPresetId: null,
  cart: [],
  posDiscount: 0,
  invFilters: { q: '', cat: '', marca: '', talla: '', color: '', estado: '', min: '', max: '' },
  kdxFilters: { local: '', tipo: '' },
  posQuery: '',
  pubFilters: { q: '', cat: '', talla: '', color: '' },

  locales: [
    { id: 1, nombre: 'Local 1 — Av. San Martín 450', short: 'Local 1 (San Martín)', direccion: 'Av. San Martín N° 450, Tacna', telefono: '052-412345' },
    { id: 2, nombre: 'Local 2 — Av. Bolognesi 820', short: 'Local 2 (Bolognesi)', direccion: 'Av. Bolognesi N° 820, Tacna', telefono: '052-429876' },
  ],
  categorias: [
    { id: 1, nombre: 'Camisas', abbr: 'CAM', silueta: 'shirt' },
    { id: 2, nombre: 'Pantalones', abbr: 'PAN', silueta: 'pants' },
    { id: 3, nombre: 'Polos', abbr: 'POL', silueta: 'polo' },
    { id: 4, nombre: 'Casacas y Chompas', abbr: 'CAS', silueta: 'jacket' },
    { id: 5, nombre: 'Bermudas y Shorts', abbr: 'BER', silueta: 'shorts' },
    { id: 6, nombre: 'Ternos y Sacos', abbr: 'TER', silueta: 'blazer' },
  ],
  marcas: [
    { id: 1, nombre: "Machi's Collection" },
    { id: 2, nombre: 'Dockers' },
    { id: 3, nombre: "Levi's" },
    { id: 4, nombre: 'Polo Ralph Lauren' },
    { id: 5, nombre: 'Tommy Hilfiger' },
    { id: 6, nombre: 'Zara Man' },
    { id: 7, nombre: 'Boston' },
  ],
  tallas: [
    { id: 1, nombre: 'S' }, { id: 2, nombre: 'M' }, { id: 3, nombre: 'L' }, { id: 4, nombre: 'XL' },
    { id: 6, nombre: '28' }, { id: 7, nombre: '30' }, { id: 8, nombre: '32' }, { id: 9, nombre: '34' },
  ],
  colores: [
    { id: 1, nombre: 'Negro', abbr: 'NEG', hex: '#141414' },
    { id: 2, nombre: 'Blanco', abbr: 'BCO', hex: '#F9FAFB' },
    { id: 3, nombre: 'Azul Marino', abbr: 'AZM', hex: '#163459' },
    { id: 4, nombre: 'Gris Plomo', abbr: 'GRP', hex: '#4B5563' },
    { id: 5, nombre: 'Azul Celeste', abbr: 'AZC', hex: '#7DB5DC' },
    { id: 6, nombre: 'Vino / Borgoña', abbr: 'VIN', hex: '#681D23' },
    { id: 7, nombre: 'Verde Militar', abbr: 'VMI', hex: '#445230' },
    { id: 8, nombre: 'Beige', abbr: 'BGE', hex: '#DECDB0' },
  ],
  metodosPago: [
    { id: 1, nombre: 'Efectivo', activo: true },
    { id: 2, nombre: 'Yape', activo: true },
    { id: 3, nombre: 'Plin', activo: true },
    { id: 4, nombre: 'Tarjeta de Débito', activo: true },
    { id: 5, nombre: 'Tarjeta de Crédito', activo: true },
  ],
  usuarios: [
    { id: 1, local_id: null, nombre_completo: 'Administrador General', documento_identidad: '40112233', username: 'admin', pwd: 'Admin1234!', rol: 'ADMINISTRADOR', intentos_fallidos: 0, bloqueado: false, activo: true },
    { id: 2, local_id: 1, nombre_completo: 'Vendedor Tienda Principal', documento_identidad: '41223344', username: 'vendedor1', pwd: 'Vendedor1234!', rol: 'VENDEDOR', intentos_fallidos: 0, bloqueado: false, activo: true },
    { id: 3, local_id: 2, nombre_completo: 'Vendedor Sucursal Mall', documento_identidad: '42334455', username: 'vendedor2', pwd: 'Vendedor1234!', rol: 'VENDEDOR', intentos_fallidos: 0, bloqueado: false, activo: true },
  ],
  productos: [
    { id: 1, categoria_id: 1, marca_id: 1, codigo_modelo: 'OXF01', nombre: 'Camisa Oxford Slim Fit', descripcion: 'Algodón peinado 100%, cuello clásico abotonado y puño ajustable.', precio_compra: 48.00, precio_venta: 95.00, activo: true },
    { id: 2, categoria_id: 2, marca_id: 2, codigo_modelo: 'CHI02', nombre: 'Pantalón Chino Stretch', descripcion: 'Gabardina elástica de corte recto ideal para oficina o uso casual.', precio_compra: 72.00, precio_venta: 139.00, activo: true },
    { id: 3, categoria_id: 3, marca_id: 4, codigo_modelo: 'PIM03', nombre: 'Polo Pima Cuello Camisero', descripcion: 'Algodón Pima peruano de fibra extralarga y cuello tejido.', precio_compra: 34.00, precio_venta: 79.00, activo: true },
    { id: 4, categoria_id: 4, marca_id: 6, codigo_modelo: 'BOM04', nombre: 'Casaca Bomber Impermeable', descripcion: 'Tejido repelente al agua con forro interior respirable.', precio_compra: 115.00, precio_venta: 219.00, activo: true },
    { id: 5, categoria_id: 2, marca_id: 3, codigo_modelo: 'JEA05', nombre: 'Jean Slim 511 Denim', descripcion: 'Denim clásico 12 oz con ligero elastano para mayor movilidad.', precio_compra: 85.00, precio_venta: 169.00, activo: true },
    { id: 6, categoria_id: 6, marca_id: 7, codigo_modelo: 'SAC06', nombre: 'Saco Blazer Sastrero', descripcion: 'Solapa muesca, doble abertura posterior y forro satinado.', precio_compra: 190.00, precio_venta: 349.00, activo: true },
  ],
  variantes: [
    { id: 1, producto_id: 1, talla_id: 2, color_id: 2, sku: 'CAM-OXF01-BCO-M', stock: { 1: 2, 2: 14 }, stock_min: { 1: 5, 2: 5 } },
    { id: 2, producto_id: 1, talla_id: 3, color_id: 5, sku: 'CAM-OXF01-AZC-L', stock: { 1: 8, 2: 4 }, stock_min: { 1: 5, 2: 5 } },
    { id: 3, producto_id: 2, talla_id: 8, color_id: 8, sku: 'PAN-CHI02-BGE-32', stock: { 1: 11, 2: 9 }, stock_min: { 1: 4, 2: 4 } },
    { id: 4, producto_id: 3, talla_id: 2, color_id: 3, sku: 'POL-PIM03-AZM-M', stock: { 1: 0, 2: 10 }, stock_min: { 1: 5, 2: 5 } },
    { id: 5, producto_id: 3, talla_id: 3, color_id: 6, sku: 'POL-PIM03-VIN-L', stock: { 1: 7, 2: 6 }, stock_min: { 1: 5, 2: 5 } },
    { id: 6, producto_id: 4, talla_id: 3, color_id: 1, sku: 'CAS-BOM04-NEG-L', stock: { 1: 3, 2: 2 }, stock_min: { 1: 4, 2: 4 } },
    { id: 7, producto_id: 5, talla_id: 8, color_id: 3, sku: 'PAN-JEA05-AZM-32', stock: { 1: 9, 2: 7 }, stock_min: { 1: 4, 2: 4 } },
    { id: 8, producto_id: 6, talla_id: 2, color_id: 4, sku: 'TER-SAC06-GRP-M', stock: { 1: 0, 2: 0 }, stock_min: { 1: 2, 2: 2 } },
  ],
  kardex: [
    { id: 101, fecha: '2026-12-07 09:15', local_id: 1, variante_id: 3, usuario: 'admin', tipo_ajuste: 'INGRESO', cantidad: 8, stock_anterior: 3, stock_resultante: 11, motivo: 'Ingreso de mercadería nueva según guía interna N° 018' },
    { id: 102, fecha: '2026-12-07 10:02', local_id: 2, variante_id: 5, usuario: 'admin', tipo_ajuste: 'TRANSFERENCIA_SALIDA', cantidad: -2, stock_anterior: 8, stock_resultante: 6, motivo: 'Traslado de reposición solicitado para mostrador Local 1' },
    { id: 103, fecha: '2026-12-07 10:02', local_id: 1, variante_id: 5, usuario: 'admin', tipo_ajuste: 'TRANSFERENCIA_ENTRADA', cantidad: 2, stock_anterior: 5, stock_resultante: 7, motivo: 'Traslado de reposición recibido desde Local 2' },
    { id: 104, fecha: '2026-12-07 11:20', local_id: 2, variante_id: 6, usuario: 'admin', tipo_ajuste: 'SALIDA_MERMA', cantidad: -1, stock_anterior: 3, stock_resultante: 2, motivo: 'Baja por cierre defectuoso detectado en revisión física' },
  ],
  ventas: [
    {
      id: 1, numero_ticket: 'TICK-L1-000145', client_uuid: null, local_id: 1, usuario_id: 2,
      fecha_venta: '2026-12-07 10:42', subtotal: 174.00, descuento: 0.00, total: 174.00,
      estado: 'COMPLETADA', motivo_anulacion: null, anulado_por: null, anulado_en: null,
      items: [
        { variante_id: 1, cantidad: 1, precio_unitario: 95.00, costo_unitario: 48.00, subtotal: 95.00 },
        { variante_id: 3, cantidad: 1, precio_unitario: 79.00, costo_unitario: 34.00, subtotal: 79.00 },
      ],
      pagos: [
        { metodo_pago_id: 1, monto: 100.00, monto_recibido: 100.00, vuelto: 0.00, referencia: null },
        { metodo_pago_id: 2, monto: 74.00, monto_recibido: null, vuelto: 0.00, referencia: '482910' },
      ],
    },
    {
      id: 2, numero_ticket: 'TICK-L2-000089', client_uuid: null, local_id: 2, usuario_id: 3,
      fecha_venta: '2026-12-07 11:35', subtotal: 219.00, descuento: 19.00, total: 200.00,
      estado: 'COMPLETADA', motivo_anulacion: null, anulado_por: null, anulado_en: null,
      items: [
        { variante_id: 6, cantidad: 1, precio_unitario: 219.00, costo_unitario: 115.00, subtotal: 219.00 },
      ],
      pagos: [
        { metodo_pago_id: 3, monto: 200.00, monto_recibido: null, vuelto: 0.00, referencia: '910344' },
      ],
    },
  ],
  presets: [
    { id: 1, nombre_reporte: 'Comparativo Diario Ambas Sedes', filtros_json: { local: 'Todos', estado: 'COMPLETADA', rango: 'Hoy' } },
    { id: 2, nombre_reporte: 'Ranking Mensual Camisas y Polos', filtros_json: { categoria: 'Camisas/Polos', rango: 'Últimos 30 días' } },
  ],
  auditoria: [
    { id: 501, fecha: '2026-12-07 09:00', usuario: 'admin', accion: 'LOGIN_SUCCESS', entidad: 'usuarios', entidad_id: 1, detalle: 'Inicio de sesión SPA Sanctum desde mostrador gerencia', ip: '192.168.1.10' },
    { id: 502, fecha: '2026-12-07 09:15', usuario: 'admin', accion: 'AJUSTE_KARDEX', entidad: 'ajustes_inventario', entidad_id: 101, detalle: 'INGRESO +8 u. PAN-CHI02-BGE-32 en Local 1', ip: '192.168.1.10' },
    { id: 503, fecha: '2026-12-07 10:42', usuario: 'vendedor1', accion: 'CREATE_VENTA', entidad: 'ventas', entidad_id: 1, detalle: 'TICK-L1-000145 por S/ 174.00 (Efectivo + Yape)', ip: '192.168.1.24' },
  ],
};

// Helpers
const $ = (id) => document.getElementById(id);
const money = (n) => `S/ ${Number(n).toFixed(2)}`;
const nowStamp = () => {
  const d = new Date();
  const pad = (x) => String(x).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
};

function currentUser() {
  return state.usuarios.find((u) => u.id === state.currentUserId) || null;
}
function byId(list, id) { return list.find((x) => x.id === Number(id)); }
function variantDetails(v) {
  const p = byId(state.productos, v.producto_id);
  const cat = byId(state.categorias, p.categoria_id);
  const marca = byId(state.marcas, p.marca_id);
  const talla = byId(state.tallas, v.talla_id);
  const color = byId(state.colores, v.color_id);
  const l1 = v.stock[1] || 0;
  const l2 = v.stock[2] || 0;
  const total = l1 + l2;
  const minSum = (v.stock_min[1] || 5) + (v.stock_min[2] || 5);
  let estado = 'Óptimo';
  if (total === 0) estado = 'Agotado';
  else if (l1 <= v.stock_min[1] || l2 <= v.stock_min[2] || total <= minSum) estado = 'Stock Bajo';
  return { v, p, cat, marca, talla, color, l1, l2, total, estado };
}

function statusBadge(estado) {
  if (estado === 'Agotado' || estado === 'ANULADA' || estado === 'Bloqueado') return `<span class="badge badge-danger">${estado}</span>`;
  if (estado === 'Stock Bajo') return `<span class="badge badge-warn">${estado}</span>`;
  return `<span class="badge badge-ok">${estado}</span>`;
}

function announce(msg) {
  $('live-announcer').textContent = msg;
  const t = document.createElement('div');
  t.className = 'toast';
  t.textContent = msg;
  $('toast-container').appendChild(t);
  setTimeout(() => t.remove(), 3400);
}

function addAudit(accion, entidad, entidad_id, detalle) {
  const u = currentUser();
  state.auditoria.unshift({
    id: (state.auditoria[0]?.id || 500) + 1,
    fecha: nowStamp(),
    usuario: u ? u.username : 'sistema',
    accion,
    entidad,
    entidad_id,
    detalle,
    ip: '192.168.1.10',
  });
}

function garmentSvg(silueta, hex) {
  const fill = hex || '#0F3D5E';
  const stroke = fill.toLowerCase() === '#f9fafb' || fill.toLowerCase() === '#decdb0' ? '#9CA3AF' : '#1F2937';
  const paths = {
    shirt: `<path d="M24 12 L34 10 L40 16 L46 10 L56 12 L72 28 L64 38 L58 32 L58 70 L22 70 L22 32 L16 38 L8 28 Z" fill="${fill}" stroke="${stroke}" stroke-width="2"/><path d="M34 10 L40 22 L46 10 M40 22 L40 70" fill="none" stroke="${stroke}" stroke-width="1.5"/>`,
    pants: `<path d="M24 10 L56 10 L60 72 L45 72 L40 34 L35 72 L20 72 Z" fill="${fill}" stroke="${stroke}" stroke-width="2"/>`,
    polo: `<path d="M24 12 L34 12 L40 18 L46 12 L56 12 L70 26 L61 36 L56 30 L56 70 L24 70 L24 30 L19 36 L10 26 Z" fill="${fill}" stroke="${stroke}" stroke-width="2"/><path d="M33 12 L40 24 L47 12" fill="none" stroke="${stroke}" stroke-width="1.5"/>`,
    jacket: `<path d="M22 12 L35 10 L40 15 L45 10 L58 12 L72 30 L64 42 L58 34 L58 70 L22 70 L22 34 L16 42 L8 30 Z" fill="${fill}" stroke="${stroke}" stroke-width="2"/><line x1="40" y1="15" x2="40" y2="70" stroke="${stroke}" stroke-width="2"/>`,
    shorts: `<path d="M22 14 L58 14 L62 52 L45 52 L40 32 L35 52 L18 52 Z" fill="${fill}" stroke="${stroke}" stroke-width="2"/>`,
    blazer: `<path d="M22 12 L34 10 L40 26 L46 10 L58 12 L72 32 L63 42 L58 35 L58 70 L22 70 L22 35 L17 42 L8 32 Z" fill="${fill}" stroke="${stroke}" stroke-width="2"/><path d="M34 10 L40 32 L46 10" fill="none" stroke="${stroke}" stroke-width="1.8"/>`,
  };
  return `<svg role="img" aria-label="Ilustración referencial de prenda" viewBox="0 0 80 80" width="92" height="92">${paths[silueta] || paths.shirt}</svg>`;
}

// Safari / legacy pointer-outside fallback for <dialog closedby="any">
function setupDialogFallbacks() {
  document.querySelectorAll('dialog').forEach((dlg) => {
    dlg.addEventListener('close', () => { dlg.returnValue = ''; });
    if (!('closedBy' in HTMLDialogElement.prototype) && dlg.getAttribute('closedby') === 'any') {
      let downOutside = false;
      const outside = (e) => {
        const r = dlg.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
      };
      dlg.addEventListener('pointerdown', (e) => { downOutside = outside(e); });
      dlg.addEventListener('pointerup', (e) => { if (downOutside && outside(e)) dlg.close(); });
    }
  });
}

// Role guard
function navItemsForUser(user) {
  const items = [];
  if (user.rol === 'ADMINISTRADOR') {
    items.push({ id: 'dashboard', label: 'Resumen General' });
  }
  items.push({ id: 'pos', label: 'Mostrador POS' });
  items.push({ id: 'inventario', label: 'Inventario Multilocal' });
  if (user.rol === 'ADMINISTRADOR') {
    items.push({ id: 'kardex', label: 'Movimientos (Kardex)' });
  }
  items.push({ id: 'ventas', label: 'Historial de Ventas' });
  if (user.rol === 'ADMINISTRADOR') {
    items.push({ id: 'catalogos', label: 'Catálogos Maestros' });
    items.push({ id: 'reportes', label: 'Reportes e Ingresos' });
    items.push({ id: 'auditoria', label: 'Auditoría' });
    items.push({ id: 'usuarios', label: 'Usuarios' });
  }
  return items;
}

function navigate(route) {
  const user = currentUser();
  if (route === 'catalogo' || route === 'login') {
    state.route = route;
    render();
    return;
  }
  if (!user) {
    state.route = 'login';
    render();
    return;
  }
  const allowed = navItemsForUser(user).map((i) => i.id);
  state.route = allowed.includes(route) ? route : allowed[0];
  if (user.rol === 'VENDEDOR' && user.local_id) state.activeLocalId = user.local_id;
  render();
}

// Render Shell vs Public vs Login
function render() {
  const root = $('app-root');
  if (state.route === 'login') {
    document.title = "Acceso de Personal | SYSELL Web — Machi's";
    root.innerHTML = renderLoginView();
    bindLoginEvents();
    return;
  }
  if (state.route === 'catalogo') {
    document.title = "Catálogo Digital | Machi's Indumentaria Masculina";
    root.innerHTML = renderPublicCatalogView();
    bindPublicEvents();
    return;
  }

  const user = currentUser();
  if (!user) {
    state.route = 'login';
    render();
    return;
  }
  const navItems = navItemsForUser(user);
  if (!navItems.some((i) => i.id === state.route)) state.route = navItems[0].id;
  const activeItem = navItems.find((i) => i.id === state.route);
  document.title = `${activeItem.label} | SYSELL Web — Machi's`;

  const navHtml = navItems.map((i) => `
    <button type="button" class="nav-item" data-nav="${i.id}" ${state.route === i.id ? 'aria-current="page"' : ''}>
      <span>${i.label}</span>
    </button>
  `).join('');

  $('mobile-nav-list').innerHTML = `
    ${navHtml}
    <hr style="border:0;border-top:1px solid var(--border-subtle);width:100%;">
    <button type="button" class="nav-item" data-nav="catalogo">Catálogo Público</button>
    <button type="button" class="nav-item" id="mobile-logout-btn">Cerrar sesión</button>
  `;

  root.innerHTML = `
    <div class="app-shell">
      <aside class="sidebar">
        <div class="brand-box">
          <span class="brand-mark">Machi's</span>
          <span class="brand-sub">SYSELL Web — Gestión Comercial</span>
        </div>
        <nav aria-label="Navegación principal" class="nav-list">${navHtml}</nav>
        <div class="sidebar-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-nav="catalogo">Ver Catálogo Público</button>
          <button type="button" class="btn btn-ghost btn-sm" id="sidebar-logout-btn">Cerrar sesión</button>
        </div>
      </aside>
      <div class="main-column">
        <header class="topbar">
          <div class="topbar-left">
            <button type="button" class="btn btn-secondary btn-sm menu-toggle" id="open-mobile-nav" aria-label="Abrir menú de navegación">☰ Menú</button>
            <div class="topbar-meta">
              <span class="badge badge-brand">${user.rol}</span>
              <span class="text-muted">${user.nombre_completo} (${user.username})</span>
              ${user.rol === 'VENDEDOR'
                ? `<span class="badge badge-neutral">${byId(state.locales, user.local_id).short}</span>`
                : `<label class="visually-hidden" for="topbar-local-select">Local activo</label>
                   <select id="topbar-local-select" class="btn btn-secondary btn-sm" aria-label="Local activo de trabajo">
                     ${state.locales.map((l) => `<option value="${l.id}" ${l.id === state.activeLocalId ? 'selected' : ''}>${l.short}</option>`).join('')}
                   </select>`
              }
            </div>
          </div>
          <div class="topbar-meta">
            <button type="button" class="btn btn-ghost btn-sm" data-nav="catalogo">Catálogo Web</button>
          </div>
        </header>
        <main id="main-content" class="page-content" tabindex="-1">
          ${renderActivePage(user)}
        </main>
      </div>
    </div>
  `;

  bindShellEvents();
}

function renderActivePage(user) {
  switch (state.route) {
    case 'dashboard': return renderDashboardView();
    case 'inventario': return renderInventarioView(user);
    case 'kardex': return renderKardexView();
    case 'pos': return renderPosView(user);
    case 'ventas': return renderVentasView(user);
    case 'catalogos': return renderCatalogosView();
    case 'reportes': return renderReportesView();
    case 'auditoria': return renderAuditoriaView();
    case 'usuarios': return renderUsuariosView();
    default: return renderDashboardView();
  }
}

// 1. Dashboard (Admin)
function renderDashboardView() {
  const details = state.variantes.map(variantDetails);
  const totalUnits = details.reduce((s, d) => s + d.total, 0);
  const l1Units = details.reduce((s, d) => s + d.l1, 0);
  const l2Units = details.reduce((s, d) => s + d.l2, 0);
  const alerts = details.filter((d) => d.estado !== 'Óptimo');
  const validSales = state.ventas.filter((v) => v.estado === 'COMPLETADA');
  const totalRevenue = validSales.reduce((s, v) => s + v.total, 0);
  const movesToday = state.kardex.length;

  return `
    <div class="page-header">
      <div>
        <h1>Resumen Operativo de Tienda</h1>
        <p class="text-muted">Control consolidado de mercadería, existencias por local, movimientos e ingresos internos.</p>
      </div>
      <div class="page-header-actions">
        <button type="button" class="btn btn-secondary" id="dash-open-kardex">+ Registrar Movimiento</button>
        <button type="button" class="btn btn-primary" data-nav="pos">Abrir Mostrador POS</button>
      </div>
    </div>

    <section class="kpi-grid" aria-label="Indicadores clave de tienda">
      <div class="kpi-card">
        <span class="kpi-label">Mercadería Física Total</span>
        <strong class="kpi-value">${totalUnits} u.</strong>
        <span class="kpi-sub">Local 1: ${l1Units} u. · Local 2: ${l2Units} u.</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Prendas con Alerta de Stock</span>
        <strong class="kpi-value">${alerts.length}</strong>
        <span class="kpi-sub">${details.filter((d) => d.estado === 'Agotado').length} agotadas · ${details.filter((d) => d.estado === 'Stock Bajo').length} por reponer</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Ingresos Registrados Hoy</span>
        <strong class="kpi-value mono">${money(totalRevenue)}</strong>
        <span class="kpi-sub">${validSales.length} tickets completados (excl. anuladas)</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Movimientos en Kardex</span>
        <strong class="kpi-value">${movesToday}</strong>
        <span class="kpi-sub">Entradas, mermas y traslados auditados</span>
      </div>
    </section>

    <div class="split-2">
      <section class="card" aria-labelledby="alerts-heading">
        <div class="page-header" style="margin-bottom:12px;">
          <h2 id="alerts-heading">Alertas y Sugerencias de Traslado (RF-77)</h2>
          <button type="button" class="btn btn-ghost btn-sm" data-nav="inventario">Ver todo</button>
        </div>
        <div class="alert-list">
          ${alerts.length === 0 ? '<p class="text-muted">Todo el inventario cumple sus umbrales mínimos en ambas sedes.</p>' : alerts.map((d) => {
            const canTransfer2to1 = d.l1 <= d.v.stock_min[1] && d.l2 > d.v.stock_min[2];
            const canTransfer1to2 = d.l2 <= d.v.stock_min[2] && d.l1 > d.v.stock_min[1];
            return `
              <div class="alert-row">
                <div>
                  <strong>${d.p.nombre} (${d.talla.nombre} · ${d.color.nombre})</strong>
                  <div class="text-muted mono" style="font-size:0.8rem;">${d.v.sku} — L1: ${d.l1} u. | L2: ${d.l2} u.</div>
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                  ${statusBadge(d.estado)}
                  ${canTransfer2to1 ? `<button type="button" class="btn btn-secondary btn-sm" data-transfer-var="${d.v.id}" data-from="2" data-to="1">Trasladar L2 → L1</button>` : ''}
                  ${canTransfer1to2 ? `<button type="button" class="btn btn-secondary btn-sm" data-transfer-var="${d.v.id}" data-from="1" data-to="2">Trasladar L1 → L2</button>` : ''}
                </div>
              </div>
            `;
          }).join('')}
        </div>
      </section>

      <section class="card" aria-labelledby="recent-kdx-heading">
        <div class="page-header" style="margin-bottom:12px;">
          <h2 id="recent-kdx-heading">Últimos Movimientos de Mercadería</h2>
          <button type="button" class="btn btn-ghost btn-sm" data-nav="kardex">Ver Kardex completo</button>
        </div>
        <div class="alert-list">
          ${state.kardex.slice(0, 5).map((k) => {
            const det = variantDetails(byId(state.variantes, k.variante_id));
            const loc = byId(state.locales, k.local_id);
            const sign = k.cantidad > 0 ? `+${k.cantidad}` : `${k.cantidad}`;
            return `
              <div class="alert-row">
                <div>
                  <strong>${det.p.nombre} (${det.talla.nombre})</strong>
                  <div class="text-muted" style="font-size:0.8rem;">${loc.short} · ${k.motivo}</div>
                </div>
                <div style="text-align:right;">
                  <span class="badge ${k.cantidad >= 0 ? 'badge-ok' : 'badge-warn'}">${k.tipo_ajuste} (${sign})</span>
                  <div class="text-muted mono" style="font-size:0.76rem;margin-top:3px;">${k.stock_anterior} → ${k.stock_resultante} u.</div>
                </div>
              </div>
            `;
          }).join('')}
        </div>
      </section>
    </div>
  `;
}

// 2. Inventario Multilocal
function renderInventarioView(user) {
  const isAdmin = user.rol === 'ADMINISTRADOR';
  const f = state.invFilters;
  const rows = state.variantes.map(variantDetails).filter((d) => {
    if (f.q && !(`${d.v.sku} ${d.p.nombre} ${d.p.codigo_modelo}`.toLowerCase().includes(f.q.toLowerCase()))) return false;
    if (f.cat && String(d.p.categoria_id) !== f.cat) return false;
    if (f.marca && String(d.p.marca_id) !== f.marca) return false;
    if (f.talla && String(d.v.talla_id) !== f.talla) return false;
    if (f.color && String(d.v.color_id) !== f.color) return false;
    if (f.estado && d.estado !== f.estado) return false;
    if (f.min && d.p.precio_venta < Number(f.min)) return false;
    if (f.max && d.p.precio_venta > Number(f.max)) return false;
    return true;
  });

  return `
    <div class="page-header">
      <div>
        <h1>Inventario Multilocal</h1>
        <p class="text-muted">Control físico en tiempo real entre Local 1 (Av. San Martín) y Local 2 (Av. Bolognesi).</p>
      </div>
      ${isAdmin ? `
      <div class="page-header-actions">
        <button type="button" class="btn btn-secondary" id="inv-open-kardex">+ Registrar Movimiento</button>
        <button type="button" class="btn btn-primary" id="inv-new-product">+ Nueva Prenda</button>
      </div>` : ''}
    </div>

    <div class="card">
      <div class="filter-bar">
        <div class="field">
          <label for="inv-q">Buscar prenda o SKU</label>
          <input id="inv-q" type="search" value="${f.q}" placeholder="Ej. OXF01, Camisa, CAM-...">
        </div>
        <div class="field">
          <label for="inv-cat">Categoría</label>
          <select id="inv-cat"><option value="">Todas</option>${state.categorias.map((c) => `<option value="${c.id}" ${f.cat === String(c.id) ? 'selected' : ''}>${c.nombre}</option>`).join('')}</select>
        </div>
        <div class="field">
          <label for="inv-talla">Talla</label>
          <select id="inv-talla"><option value="">Todas</option>${state.tallas.map((t) => `<option value="${t.id}" ${f.talla === String(t.id) ? 'selected' : ''}>${t.nombre}</option>`).join('')}</select>
        </div>
        <div class="field">
          <label for="inv-color">Color</label>
          <select id="inv-color"><option value="">Todos</option>${state.colores.map((c) => `<option value="${c.id}" ${f.color === String(c.id) ? 'selected' : ''}>${c.nombre}</option>`).join('')}</select>
        </div>
        <div class="field">
          <label for="inv-estado">Estado</label>
          <select id="inv-estado">
            <option value="">Todos</option>
            <option value="Óptimo" ${f.estado === 'Óptimo' ? 'selected' : ''}>Óptimo</option>
            <option value="Stock Bajo" ${f.estado === 'Stock Bajo' ? 'selected' : ''}>Stock Bajo</option>
            <option value="Agotado" ${f.estado === 'Agotado' ? 'selected' : ''}>Agotado</option>
          </select>
        </div>
        <div class="field">
          <label for="inv-min">Precio mín. (S/)</label>
          <input id="inv-min" type="number" min="0" value="${f.min}" placeholder="0">
        </div>
        <div class="field">
          <label for="inv-max">Precio máx. (S/)</label>
          <input id="inv-max" type="number" min="0" value="${f.max}" placeholder="500">
        </div>
      </div>
    </div>

    <div tabindex="0" role="region" aria-labelledby="inv-table-cap" class="table-wrapper">
      <table class="data-table">
        <caption id="inv-table-cap">Variantes de prendas registradas (${rows.length})</caption>
        <thead>
          <tr>
            <th scope="col">Prenda / Marca</th>
            <th scope="col">SKU</th>
            <th scope="col">Talla / Color</th>
            <th scope="col" class="num-col">Local 1</th>
            <th scope="col" class="num-col">Local 2</th>
            <th scope="col" class="num-col">Total</th>
            ${isAdmin ? '<th scope="col" class="num-col">P. Compra</th>' : ''}
            <th scope="col" class="num-col">P. Venta</th>
            <th scope="col">Estado</th>
            ${isAdmin ? '<th scope="col">Acciones</th>' : ''}
          </tr>
        </thead>
        <tbody>
          ${rows.map((d) => `
            <tr>
              <th scope="row">${d.p.nombre}<br><span class="text-muted" style="font-weight:400;font-size:0.8rem;">${d.marca.nombre} · ${d.cat.nombre}</span></th>
              <td data-label="SKU" class="mono">${d.v.sku}</td>
              <td data-label="Talla / Color">
                <span style="display:inline-flex;align-items:center;gap:6px;">
                  <span class="swatch" style="background:${d.color.hex}"></span>
                  ${d.talla.nombre} · ${d.color.nombre}
                </span>
              </td>
              <td data-label="Local 1" class="num-col">${d.l1}</td>
              <td data-label="Local 2" class="num-col">${d.l2}</td>
              <td data-label="Total" class="num-col"><strong>${d.total}</strong></td>
              ${isAdmin ? `<td data-label="P. Compra" class="num-col mono">${money(d.p.precio_compra)}</td>` : ''}
              <td data-label="P. Venta" class="num-col mono">${money(d.p.precio_venta)}</td>
              <td data-label="Estado">${statusBadge(d.estado)}</td>
              ${isAdmin ? `
                <td data-label="Acciones">
                  <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button type="button" class="btn btn-secondary btn-sm" data-edit-prod="${d.p.id}">Editar</button>
                    <button type="button" class="btn btn-ghost btn-sm" data-adjust-var="${d.v.id}">Ajustar</button>
                  </div>
                </td>
              ` : ''}
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>
  `;
}

// 3. Movimientos / Kardex
function renderKardexView() {
  const kf = state.kdxFilters;
  const rows = state.kardex.filter((k) => {
    if (kf.local && String(k.local_id) !== kf.local) return false;
    if (kf.tipo && k.tipo_ajuste !== kf.tipo) return false;
    return true;
  });
  return `
    <div class="page-header">
      <div>
        <h1>Movimientos e Ingresos (Kardex)</h1>
        <p class="text-muted">Registro cronológico inmutable de entradas de mercadería, mermas, correcciones, traslados y anulaciones.</p>
      </div>
      <div class="page-header-actions">
        <button type="button" class="btn btn-primary" id="kdx-new-btn">+ Registrar Movimiento</button>
      </div>
    </div>

    <div class="card">
      <div class="filter-bar">
        <div class="field">
          <label for="kdx-filter-local">Filtrar por Local</label>
          <select id="kdx-filter-local"><option value="">Todos los locales</option>${state.locales.map((l) => `<option value="${l.id}" ${kf.local === String(l.id) ? 'selected' : ''}>${l.short}</option>`).join('')}</select>
        </div>
        <div class="field">
          <label for="kdx-filter-tipo">Tipo de Movimiento</label>
          <select id="kdx-filter-tipo">
            <option value="">Todos los tipos</option>
            ${['INGRESO', 'SALIDA_MERMA', 'CORRECCION', 'TRANSFERENCIA_SALIDA', 'TRANSFERENCIA_ENTRADA', 'ANULACION_VENTA'].map((t) => `<option value="${t}" ${kf.tipo === t ? 'selected' : ''}>${t}</option>`).join('')}
          </select>
        </div>
      </div>
    </div>

    <div tabindex="0" role="region" aria-labelledby="kdx-table-cap" class="table-wrapper">
      <table class="data-table">
        <caption id="kdx-table-cap">Asientos cronológicos de Kardex (${rows.length})</caption>
        <thead>
          <tr>
            <th scope="col">Fecha</th>
            <th scope="col">Prenda / SKU</th>
            <th scope="col">Local</th>
            <th scope="col">Tipo</th>
            <th scope="col" class="num-col">Ant.</th>
            <th scope="col" class="num-col">Var.</th>
            <th scope="col" class="num-col">Res.</th>
            <th scope="col">Motivo</th>
            <th scope="col">Usuario</th>
          </tr>
        </thead>
        <tbody>
          ${rows.map((k) => {
            const det = variantDetails(byId(state.variantes, k.variante_id));
            const loc = byId(state.locales, k.local_id);
            const sign = k.cantidad > 0 ? `+${k.cantidad}` : `${k.cantidad}`;
            return `
              <tr>
                <th scope="row" class="mono">${k.fecha}</th>
                <td data-label="Prenda">${det.p.nombre} <span class="mono text-muted">(${det.v.sku})</span></td>
                <td data-label="Local">${loc.short}</td>
                <td data-label="Tipo"><span class="badge ${k.cantidad >= 0 ? 'badge-ok' : 'badge-warn'}">${k.tipo_ajuste}</span></td>
                <td data-label="Anterior" class="num-col">${k.stock_anterior}</td>
                <td data-label="Variación" class="num-col"><strong>${sign}</strong></td>
                <td data-label="Resultante" class="num-col">${k.stock_resultante}</td>
                <td data-label="Motivo">${k.motivo}</td>
                <td data-label="Usuario" class="mono">${k.usuario}</td>
              </tr>
            `;
          }).join('')}
        </tbody>
      </table>
    </div>
  `;
}

// 4. Mostrador POS (Registro declarativo sin pasarela bancaria)
function renderPosView(user) {
  const local = byId(state.locales, state.activeLocalId);
  const query = state.posQuery.toLowerCase();
  const items = state.variantes.map(variantDetails).filter((d) => {
    if (!query) return true;
    return `${d.v.sku} ${d.p.nombre} ${d.color.nombre} ${d.talla.nombre}`.toLowerCase().includes(query);
  });

  const subtotal = state.cart.reduce((s, c) => s + c.precio * c.qty, 0);
  const desc = Math.min(subtotal, Math.max(0, Number(state.posDiscount) || 0));
  const total = Math.max(0, subtotal - desc);

  return `
    <div class="page-header">
      <div>
        <h1>Mostrador POS — ${local.short}</h1>
        <p class="text-muted">Registro ágil de salida por venta en tienda con cálculo en servidor y cobro declarativo (sin pasarela online).</p>
      </div>
    </div>

    <div class="pos-grid">
      <section class="card" aria-labelledby="pos-catalog-h">
        <div class="field">
          <label for="pos-search" id="pos-catalog-h">Buscar prenda por SKU, nombre o talla</label>
          <input id="pos-search" type="search" value="${state.posQuery}" placeholder="Escanea o escribe SKU (ej. CAM-OXF01-BCO-M)...">
        </div>
        <div class="pos-catalog-grid">
          ${items.map((d) => {
            const avail = d.v.stock[state.activeLocalId] || 0;
            const inCart = state.cart.find((c) => c.variante_id === d.v.id)?.qty || 0;
            const remaining = avail - inCart;
            return `
              <button type="button" class="pos-item-card" data-add-cart="${d.v.id}" ${remaining <= 0 ? 'disabled' : ''}>
                <div class="pos-item-top">
                  <span class="mono" style="font-size:0.75rem;color:var(--ink-secondary);">${d.v.sku}</span>
                  <span class="badge ${remaining > 0 ? 'badge-ok' : 'badge-danger'}">${remaining} disp.</span>
                </div>
                <strong style="font-size:0.94rem;">${d.p.nombre}</strong>
                <div style="display:flex;align-items:center;gap:6px;font-size:0.82rem;color:var(--ink-secondary);">
                  <span class="swatch" style="background:${d.color.hex}"></span>
                  <span>Talla ${d.talla.nombre} · ${d.color.nombre}</span>
                </div>
                <strong class="mono" style="margin-top:auto;color:var(--brand-primary);font-size:1.05rem;">${money(d.p.precio_venta)}</strong>
              </button>
            `;
          }).join('')}
        </div>
      </section>

      <aside class="pos-ticket-card" aria-labelledby="pos-ticket-h">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <h2 id="pos-ticket-h">Detalle de Venta</h2>
          <span class="badge badge-neutral">${user.username}</span>
        </div>
        <div class="cart-list">
          ${state.cart.length === 0 ? '<p class="text-muted">Selecciona prendas del listado para iniciar una venta.</p>' : state.cart.map((c) => {
            const det = variantDetails(byId(state.variantes, c.variante_id));
            return `
              <div class="cart-row">
                <div>
                  <strong style="font-size:0.88rem;">${det.p.nombre}</strong>
                  <div class="text-muted mono" style="font-size:0.76rem;">${det.talla.nombre} · ${money(c.precio)} c/u</div>
                </div>
                <div class="qty-control">
                  <button type="button" data-cart-dec="${c.variante_id}" aria-label="Disminuir cantidad">−</button>
                  <span>${c.qty}</span>
                  <button type="button" data-cart-inc="${c.variante_id}" aria-label="Aumentar cantidad">+</button>
                </div>
                <strong class="mono">${money(c.precio * c.qty)}</strong>
              </div>
            `;
          }).join('')}
        </div>

        <div class="field">
          <label for="pos-discount">Descuento comercial (S/)</label>
          <input id="pos-discount" type="number" min="0" step="0.50" value="${state.posDiscount}">
        </div>

        <div class="ticket-totals">
          <div class="total-line"><span>Subtotal</span><span class="mono">${money(subtotal)}</span></div>
          <div class="total-line"><span>Descuento</span><span class="mono">- ${money(desc)}</span></div>
          <div class="total-line total-grand"><span>Total a Registrar</span><span class="mono">${money(total)}</span></div>
        </div>

        <button type="button" class="btn btn-primary btn-lg" id="pos-open-checkout" ${state.cart.length === 0 ? 'disabled' : ''}>
          Registrar Cobro y Ticket →
        </button>
      </aside>
    </div>
  `;
}

// 5. Historial de Ventas
function renderVentasView(user) {
  const isAdmin = user.rol === 'ADMINISTRADOR';
  const rows = state.ventas.filter((v) => isAdmin || v.local_id === user.local_id);

  return `
    <div class="page-header">
      <div>
        <h1>Historial de Ventas Internas</h1>
        <p class="text-muted">${isAdmin ? 'Consolidado de tickets de ambos locales con opción de anulación supervisada.' : `Tickets emitidos en ${byId(state.locales, user.local_id).short}.`}</p>
      </div>
    </div>

    <div tabindex="0" role="region" aria-labelledby="sales-table-cap" class="table-wrapper">
      <table class="data-table">
        <caption id="sales-table-cap">Comprobantes internos emitidos (${rows.length})</caption>
        <thead>
          <tr>
            <th scope="col">N° Ticket</th>
            <th scope="col">Fecha</th>
            <th scope="col">Local</th>
            <th scope="col">Vendedor</th>
            <th scope="col">Medios Declarados</th>
            <th scope="col" class="num-col">Total</th>
            <th scope="col">Estado</th>
            <th scope="col">Acciones</th>
          </tr>
        </thead>
        <tbody>
          ${rows.map((s) => {
            const loc = byId(state.locales, s.local_id);
            const usr = byId(state.usuarios, s.usuario_id);
            const payTxt = s.pagos.map((p) => `${byId(state.metodosPago, p.metodo_pago_id).nombre}: ${money(p.monto)}`).join(' + ');
            return `
              <tr>
                <th scope="row" class="mono">${s.numero_ticket}</th>
                <td data-label="Fecha" class="mono">${s.fecha_venta}</td>
                <td data-label="Local">${loc.short}</td>
                <td data-label="Vendedor">${usr ? usr.username : '—'}</td>
                <td data-label="Medios">${payTxt}</td>
                <td data-label="Total" class="num-col mono"><strong>${money(s.total)}</strong></td>
                <td data-label="Estado">${statusBadge(s.estado)}</td>
                <td data-label="Acciones">
                  <div style="display:flex;gap:6px;">
                    <button type="button" class="btn btn-secondary btn-sm" data-view-ticket="${s.id}">Ver Ticket</button>
                    ${isAdmin && s.estado === 'COMPLETADA' ? `<button type="button" class="btn btn-danger btn-sm" data-void-sale="${s.id}">Anular</button>` : ''}
                  </div>
                </td>
              </tr>
            `;
          }).join('')}
        </tbody>
      </table>
    </div>
  `;
}

// 6. Catálogos Maestros Cerrados (Tabs accesibles)
function renderCatalogosView() {
  const tabs = [
    { id: 'categorias', label: 'Categorías' },
    { id: 'marcas', label: 'Marcas' },
    { id: 'tallas', label: 'Tallas' },
    { id: 'colores', label: 'Colores (HEX)' },
    { id: 'metodosPago', label: 'Medios de Pago' },
  ];
  const active = state.activeCatalogTab;
  const list = state[active] || [];

  return `
    <div class="page-header">
      <div>
        <h1>Catálogos Maestros Cerrados (RF-74)</h1>
        <p class="text-muted">Listas controladas con integridad referencial para garantizar datos uniformes en toda la tienda.</p>
      </div>
      <div class="page-header-actions">
        <button type="button" class="btn btn-primary" id="cat-add-btn">+ Agregar a ${tabs.find((t) => t.id === active).label}</button>
      </div>
    </div>

    <div class="card">
      <div role="tablist" aria-label="Categorías de catálogos maestros" class="tablist">
        ${tabs.map((t) => `
          <button type="button" role="tab" class="tab-btn" id="tab-${t.id}" aria-selected="${active === t.id}" data-cat-tab="${t.id}">${t.label}</button>
        `).join('')}
      </div>

      <div role="tabpanel" aria-labelledby="tab-${active}" style="margin-top:16px;">
        <div tabindex="0" role="region" aria-label="Valores del catálogo seleccionado" class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">ID</th>
                <th scope="col">Nombre</th>
                ${active === 'colores' ? '<th scope="col">Muestra HEX</th>' : ''}
                <th scope="col">Uso en Prendas</th>
              </tr>
            </thead>
            <tbody>
              ${list.map((item) => {
                let refs = 0;
                if (active === 'categorias') refs = state.productos.filter((p) => p.categoria_id === item.id).length;
                if (active === 'marcas') refs = state.productos.filter((p) => p.marca_id === item.id).length;
                if (active === 'tallas') refs = state.variantes.filter((v) => v.talla_id === item.id).length;
                if (active === 'colores') refs = state.variantes.filter((v) => v.color_id === item.id).length;
                return `
                  <tr>
                    <th scope="row" class="mono">#${item.id}</th>
                    <td data-label="Nombre"><strong>${item.nombre}</strong></td>
                    ${active === 'colores' ? `<td data-label="HEX"><span style="display:inline-flex;align-items:center;gap:8px;" class="mono"><span class="swatch" style="background:${item.hex}"></span>${item.hex}</span></td>` : ''}
                    <td data-label="Uso">${active === 'metodosPago' ? '<span class="badge badge-ok">Activo (Declarativo)</span>' : refs > 0 ? `<span class="badge badge-brand">${refs} registros (Protegido RF-28)</span>` : '<span class="badge badge-neutral">Sin uso directo</span>'}</td>
                  </tr>
                `;
              }).join('')}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  `;
}

// 7. Reportes e Ingresos
function renderReportesView() {
  const valid = state.ventas.filter((v) => v.estado === 'COMPLETADA');
  const revL1 = valid.filter((v) => v.local_id === 1).reduce((s, v) => s + v.total, 0);
  const revL2 = valid.filter((v) => v.local_id === 2).reduce((s, v) => s + v.total, 0);
  const maxRev = Math.max(revL1, revL2, 1);

  const countsByVar = {};
  valid.forEach((v) => v.items.forEach((it) => { countsByVar[it.variante_id] = (countsByVar[it.variante_id] || 0) + it.cantidad; }));
  const ranking = Object.entries(countsByVar).map(([vid, qty]) => ({ det: variantDetails(byId(state.variantes, vid)), qty })).sort((a, b) => b.qty - a.qty);

  return `
    <div class="page-header">
      <div>
        <h1>Reportes e Ingresos Netos</h1>
        <p class="text-muted">Cálculo automático excluyendo tickets anulados (<code>estado = 'COMPLETADA'</code>).</p>
      </div>
      <div class="page-header-actions">
        <button type="button" class="btn btn-secondary" id="rep-export-csv">Exportar CSV / Excel</button>
        <button type="button" class="btn btn-primary" id="rep-print-pdf">Imprimir Reporte PDF</button>
      </div>
    </div>

    <div class="split-2">
      <section class="card">
        <h2>Comparativo entre Locales (Ingresos Netos)</h2>
        <div style="display:flex;flex-direction:column;gap:14px;margin-top:14px;">
          <div>
            <div style="display:flex;justify-content:space-between;"><strong>Local 1 — Av. San Martín</strong><span class="mono">${money(revL1)}</span></div>
            <div class="bar-track"><div class="bar-fill" style="width:${(revL1 / maxRev) * 100}%"></div></div>
          </div>
          <div>
            <div style="display:flex;justify-content:space-between;"><strong>Local 2 — Av. Bolognesi</strong><span class="mono">${money(revL2)}</span></div>
            <div class="bar-track"><div class="bar-fill" style="width:${(revL2 / maxRev) * 100}%"></div></div>
          </div>
        </div>
        <hr style="border:0;border-top:1px solid var(--border-subtle);margin:16px 0;">
        <h2 style="margin-bottom:8px;">Presets de Filtros Guardados (RF-62)</h2>
        <div class="alert-list">
          ${state.presets.map((pr) => `<div class="alert-row"><span>${pr.nombre_reporte}</span><span class="badge badge-neutral">${pr.filtros_json.rango}</span></div>`).join('')}
        </div>
      </section>

      <section class="card">
        <h2>Ranking de Prendas Vendidas</h2>
        <div class="alert-list" style="margin-top:14px;">
          ${ranking.length === 0 ? '<p class="text-muted">Sin ventas completadas aún.</p>' : ranking.map((r, idx) => `
            <div class="alert-row">
              <div><strong>#${idx + 1} ${r.det.p.nombre}</strong><div class="text-muted mono" style="font-size:0.78rem;">${r.det.v.sku}</div></div>
              <span class="badge badge-brand">${r.qty} u. vendidas</span>
            </div>
          `).join('')}
        </div>
      </section>
    </div>
  `;
}

// 8. Auditoría Inmutable (INSERT ONLY)
function renderAuditoriaView() {
  return `
    <div class="page-header">
      <div>
        <h1>Bitácora Inmutable de Auditoría (INSERT ONLY)</h1>
        <p class="text-muted">Registro cronológico de operaciones críticas sin botones de modificación ni eliminación (RNF-04).</p>
      </div>
    </div>

    <div tabindex="0" role="region" aria-labelledby="aud-table-cap" class="table-wrapper">
      <table class="data-table">
        <caption id="aud-table-cap">Eventos auditados (${state.auditoria.length})</caption>
        <thead>
          <tr>
            <th scope="col">Fecha</th>
            <th scope="col">Usuario</th>
            <th scope="col">Acción</th>
            <th scope="col">Entidad / ID</th>
            <th scope="col">Detalle del Evento</th>
            <th scope="col">IP</th>
          </tr>
        </thead>
        <tbody>
          ${state.auditoria.map((a) => `
            <tr>
              <th scope="row" class="mono">${a.fecha}</th>
              <td data-label="Usuario" class="mono">${a.usuario}</td>
              <td data-label="Acción"><span class="badge ${a.accion.includes('FAILED') || a.accion.includes('ANULAR') ? 'badge-danger' : 'badge-neutral'}">${a.accion}</span></td>
              <td data-label="Entidad" class="mono">${a.entidad} #${a.entidad_id}</td>
              <td data-label="Detalle">${a.detalle}</td>
              <td data-label="IP" class="mono">${a.ip}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>
  `;
}

// 9. Usuarios RBAC
function renderUsuariosView() {
  return `
    <div class="page-header">
      <div>
        <h1>Administración de Usuarios y Roles (RBAC)</h1>
        <p class="text-muted">Control de cuentas, asignaciones de tienda y desbloqueo tras 3 intentos fallidos (RF-06, RF-10..14).</p>
      </div>
      <div class="page-header-actions">
        <button type="button" class="btn btn-primary" id="usr-new-btn">+ Nuevo Usuario</button>
      </div>
    </div>

    <div tabindex="0" role="region" aria-labelledby="usr-table-cap" class="table-wrapper">
      <table class="data-table">
        <caption id="usr-table-cap">Cuentas registradas (${state.usuarios.length})</caption>
        <thead>
          <tr>
            <th scope="col">Nombre Completo</th>
            <th scope="col">Usuario</th>
            <th scope="col">DNI</th>
            <th scope="col">Rol</th>
            <th scope="col">Local</th>
            <th scope="col">Estado</th>
            <th scope="col">Acciones</th>
          </tr>
        </thead>
        <tbody>
          ${state.usuarios.map((u) => {
            const loc = u.local_id ? byId(state.locales, u.local_id).short : 'Todos (Global)';
            const est = u.bloqueado ? 'Bloqueado' : (u.activo ? 'Óptimo' : 'ANULADA');
            const label = u.bloqueado ? 'Bloqueado' : (u.activo ? 'Activo' : 'Inactivo');
            return `
              <tr>
                <th scope="row">${u.nombre_completo}</th>
                <td data-label="Usuario" class="mono">${u.username}</td>
                <td data-label="DNI" class="mono">${u.documento_identidad}</td>
                <td data-label="Rol"><span class="badge badge-brand">${u.rol}</span></td>
                <td data-label="Local">${loc}</td>
                <td data-label="Estado"><span class="badge ${u.bloqueado || !u.activo ? 'badge-danger' : 'badge-ok'}">${label}</span></td>
                <td data-label="Acciones">
                  <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    ${u.bloqueado ? `<button type="button" class="btn btn-secondary btn-sm" data-unlock-user="${u.id}">Desbloquear</button>` : ''}
                    ${u.id !== state.currentUserId ? `<button type="button" class="btn btn-ghost btn-sm" data-toggle-user="${u.id}">${u.activo ? 'Desactivar' : 'Reactivar'}</button>` : '<span class="text-muted" style="font-size:0.8rem;">Sesión actual</span>'}
                  </div>
                </td>
              </tr>
            `;
          }).join('')}
        </tbody>
      </table>
    </div>
  `;
}

// 10. Catálogo Digital Público (Sin login, sin precio_compra, sin pasarela de pago)
function renderPublicCatalogView() {
  const pf = state.pubFilters;
  const user = currentUser();
  const cards = state.productos.filter((p) => p.activo).map((p) => {
    const vars = state.variantes.filter((v) => v.producto_id === p.id).map(variantDetails);
    const cat = byId(state.categorias, p.categoria_id);
    const marca = byId(state.marcas, p.marca_id);
    const l1 = vars.reduce((s, d) => s + d.l1, 0);
    const l2 = vars.reduce((s, d) => s + d.l2, 0);
    return { p, vars, cat, marca, l1, l2, mainVar: vars[0] };
  }).filter((item) => {
    if (pf.q && !(`${item.p.nombre} ${item.p.descripcion} ${item.marca.nombre}`.toLowerCase().includes(pf.q.toLowerCase()))) return false;
    if (pf.cat && String(item.p.categoria_id) !== pf.cat) return false;
    if (pf.talla && !item.vars.some((v) => String(v.v.talla_id) === pf.talla)) return false;
    if (pf.color && !item.vars.some((v) => String(v.v.color_id) === pf.color)) return false;
    return true;
  });

  return `
    <header class="public-header">
      <div>
        <span class="brand-mark">Machi's</span>
        <span class="brand-sub">Indumentaria Masculina — Tacna, Perú</span>
      </div>
      <div style="display:flex;gap:10px;align-items:center;">
        <button type="button" class="btn btn-primary btn-sm" id="pub-staff-btn">
          ${user ? 'Volver al Panel Interno' : 'Acceso Personal'}
        </button>
      </div>
    </header>

    <main id="main-content" class="page-content" tabindex="-1">
      <section class="public-hero">
        <div>
          <h1>Catálogo Oficial de Tienda</h1>
          <p>Explora nuestras prendas vigentes y consulta la disponibilidad física en tiempo real en nuestras dos sucursales de Tacna. Atención directa en tienda o por WhatsApp.</p>
        </div>
        <div style="font-size:0.85rem;color:#DCE8F2;">
          <div><strong>Local 1:</strong> Av. San Martín N° 450</div>
          <div><strong>Local 2:</strong> Av. Bolognesi N° 820</div>
        </div>
      </section>

      <section class="card" aria-label="Filtros del catálogo público">
        <div class="filter-bar">
          <div class="field">
            <label for="pub-q">Buscar prenda o estilo</label>
            <input id="pub-q" type="search" value="${pf.q}" placeholder="Ej. Camisa Oxford, Polo Pima, Jeans...">
          </div>
          <div class="field">
            <label for="pub-cat">Categoría</label>
            <select id="pub-cat"><option value="">Todas</option>${state.categorias.map((c) => `<option value="${c.id}" ${pf.cat === String(c.id) ? 'selected' : ''}>${c.nombre}</option>`).join('')}</select>
          </div>
          <div class="field">
            <label for="pub-talla">Talla</label>
            <select id="pub-talla"><option value="">Todas</option>${state.tallas.map((t) => `<option value="${t.id}" ${pf.talla === String(t.id) ? 'selected' : ''}>${t.nombre}</option>`).join('')}</select>
          </div>
          <div class="field">
            <label for="pub-color">Color</label>
            <select id="pub-color"><option value="">Todos</option>${state.colores.map((c) => `<option value="${c.id}" ${pf.color === String(c.id) ? 'selected' : ''}>${c.nombre}</option>`).join('')}</select>
          </div>
        </div>
      </section>

      <section class="catalog-grid" aria-label="Prendas disponibles">
        ${cards.map((c) => `
          <article class="product-card">
            <div class="garment-visual">
              ${garmentSvg(c.cat.silueta, c.mainVar ? c.mainVar.color.hex : '#0F3D5E')}
              <span class="badge ${c.l1 + c.l2 > 0 ? 'badge-ok' : 'badge-danger'}" style="position:absolute;top:10px;right:10px;">
                ${c.l1 + c.l2 > 0 ? 'Disponible' : 'Temporalmente Agotado'}
              </span>
            </div>
            <div class="product-card-body">
              <span class="text-muted" style="font-size:0.78rem;">${c.marca.nombre} · ${c.cat.nombre}</span>
              <h2>${c.p.nombre}</h2>
              <p class="price-tag">${money(c.p.precio_venta)}</p>
              <div style="display:flex;gap:6px;flex-wrap:wrap;font-size:0.78rem;">
                <span class="badge ${c.l1 > 0 ? 'badge-neutral' : 'badge-danger'}">San Martín: ${c.l1 > 0 ? `${c.l1} u.` : 'Agotado'}</span>
                <span class="badge ${c.l2 > 0 ? 'badge-neutral' : 'badge-danger'}">Bolognesi: ${c.l2 > 0 ? `${c.l2} u.` : 'Agotado'}</span>
              </div>
              <button type="button" class="btn btn-secondary btn-sm" style="margin-top:auto;" data-public-detail="${c.p.id}">Ver Tallas y Consultar</button>
            </div>
          </article>
        `).join('')}
      </section>
    </main>
  `;
}

// 11. Login View
function renderLoginView() {
  return `
    <main id="main-content" class="login-shell">
      <section class="login-card" aria-labelledby="login-title">
        <div>
          <span class="brand-mark">Machi's</span>
          <h1 id="login-title" style="margin-top:8px;">Acceso al Sistema</h1>
          <p class="text-muted">Control de inventario, Kardex y mostrador POS.</p>
        </div>

        <form id="login-form" novalidate style="display:flex;flex-direction:column;gap:14px;">
          <div class="field">
            <label for="login-username">Usuario</label>
            <input id="login-username" name="username" type="text" required autocomplete="username" placeholder="Ingresa tu usuario">
          </div>
          <div class="field">
            <label for="login-password">Contraseña</label>
            <div class="password-wrap">
              <input id="login-password" name="password" type="password" required autocomplete="current-password" placeholder="Ingresa tu contraseña">
              <button type="button" class="btn btn-secondary btn-sm" id="toggle-pwd-btn" aria-label="Mostrar u ocultar contraseña">Mostrar</button>
            </div>
          </div>
          <p id="login-error" class="form-error" role="alert" hidden></p>
          <button type="submit" class="btn btn-primary btn-lg">Iniciar Sesión</button>
        </form>

        <div class="login-creds-box">
          <strong>Cuentas de prueba configuradas (seeds.sql):</strong><br>
          Admin: <code class="mono">admin</code> / <code class="mono">Admin1234!</code><br>
          Vendedor L1: <code class="mono">vendedor1</code> / <code class="mono">Vendedor1234!</code>
        </div>

        <button type="button" class="btn btn-ghost btn-sm" id="login-to-public">← Volver al Catálogo Digital Público</button>
      </section>
    </main>
  `;
}

// Event Binding & Modal Logic
function bindShellEvents() {
  document.querySelectorAll('[data-nav]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const dlg = $('mobile-nav-dialog');
      if (dlg.open) dlg.close();
      navigate(btn.dataset.nav);
    });
  });

  const logout = () => {
    addAudit('LOGOUT', 'usuarios', state.currentUserId, 'Cierre de sesión voluntario');
    state.currentUserId = null;
    state.cart = [];
    navigate('login');
  };
  $('sidebar-logout-btn')?.addEventListener('click', logout);
  $('mobile-logout-btn')?.addEventListener('click', logout);
  $('open-mobile-nav')?.addEventListener('click', () => $('mobile-nav-dialog').showModal());

  $('topbar-local-select')?.addEventListener('change', (e) => {
    state.activeLocalId = Number(e.target.value);
    state.cart = [];
    announce(`Local activo cambiado a ${byId(state.locales, state.activeLocalId).short}`);
    render();
  });

  // Dashboard actions
  $('dash-open-kardex')?.addEventListener('click', () => openKardexModal());
  document.querySelectorAll('[data-transfer-var]').forEach((b) => {
    b.addEventListener('click', () => openKardexModal({
      variante_id: b.dataset.transferVar,
      tipo: 'TRANSFERENCIA',
      local_id: b.dataset.from,
      destino_id: b.dataset.to,
    }));
  });

  // Inventario filters & buttons
  const bindInv = (id, key) => $(id)?.addEventListener('input', (e) => { state.invFilters[key] = e.target.value; render(); });
  bindInv('inv-q', 'q');
  bindInv('inv-min', 'min');
  bindInv('inv-max', 'max');
  ['inv-cat', 'inv-talla', 'inv-color', 'inv-estado'].forEach((id) => {
    const map = { 'inv-cat': 'cat', 'inv-talla': 'talla', 'inv-color': 'color', 'inv-estado': 'estado' };
    $(id)?.addEventListener('change', (e) => { state.invFilters[map[id]] = e.target.value; render(); });
  });
  $('inv-new-product')?.addEventListener('click', () => openProductModal(null));
  $('inv-open-kardex')?.addEventListener('click', () => openKardexModal());
  document.querySelectorAll('[data-edit-prod]').forEach((b) => b.addEventListener('click', () => openProductModal(Number(b.dataset.editProd))));
  document.querySelectorAll('[data-adjust-var]').forEach((b) => b.addEventListener('click', () => openKardexModal({ variante_id: b.dataset.adjustVar })));

  // Kardex filters & button
  $('kdx-filter-local')?.addEventListener('change', (e) => { state.kdxFilters.local = e.target.value; render(); });
  $('kdx-filter-tipo')?.addEventListener('change', (e) => { state.kdxFilters.tipo = e.target.value; render(); });
  $('kdx-new-btn')?.addEventListener('click', () => openKardexModal());

  // POS
  $('pos-search')?.addEventListener('input', (e) => { state.posQuery = e.target.value; render(); const inp = $('pos-search'); inp.focus(); inp.setSelectionRange(inp.value.length, inp.value.length); });
  $('pos-discount')?.addEventListener('input', (e) => { state.posDiscount = Number(e.target.value) || 0; render(); });
  document.querySelectorAll('[data-add-cart]').forEach((b) => {
    b.addEventListener('click', () => {
      const vid = Number(b.dataset.addCart);
      const det = variantDetails(byId(state.variantes, vid));
      const avail = det.v.stock[state.activeLocalId] || 0;
      const existing = state.cart.find((c) => c.variante_id === vid);
      if (existing) {
        if (existing.qty >= avail) return;
        existing.qty += 1;
      } else {
        state.cart.push({ variante_id: vid, qty: 1, precio: det.p.precio_venta, costo: det.p.precio_compra });
      }
      announce(`${det.p.nombre} agregado a la venta`);
      render();
    });
  });
  document.querySelectorAll('[data-cart-inc]').forEach((b) => {
    b.addEventListener('click', () => {
      const vid = Number(b.dataset.cartInc);
      const item = state.cart.find((c) => c.variante_id === vid);
      const avail = byId(state.variantes, vid).stock[state.activeLocalId] || 0;
      if (item && item.qty < avail) { item.qty += 1; render(); }
    });
  });
  document.querySelectorAll('[data-cart-dec]').forEach((b) => {
    b.addEventListener('click', () => {
      const vid = Number(b.dataset.cartDec);
      const idx = state.cart.findIndex((c) => c.variante_id === vid);
      if (idx >= 0) {
        state.cart[idx].qty -= 1;
        if (state.cart[idx].qty <= 0) state.cart.splice(idx, 1);
        render();
      }
    });
  });
  $('pos-open-checkout')?.addEventListener('click', openCheckoutModal);

  // Ventas
  document.querySelectorAll('[data-view-ticket]').forEach((b) => b.addEventListener('click', () => openTicketModal(Number(b.dataset.viewTicket))));
  document.querySelectorAll('[data-void-sale]').forEach((b) => b.addEventListener('click', () => openVoidModal(Number(b.dataset.voidSale))));

  // Catálogos tabs
  document.querySelectorAll('[data-cat-tab]').forEach((b) => b.addEventListener('click', () => { state.activeCatalogTab = b.dataset.catTab; render(); }));
  $('cat-add-btn')?.addEventListener('click', () => {
    $('cat-kind').value = state.activeCatalogTab;
    $('cat-name').value = '';
    $('cat-hex-wrap').hidden = state.activeCatalogTab !== 'colores';
    $('catalog-form-error').hidden = true;
    $('catalog-dialog').showModal();
  });

  // Reportes
  $('rep-export-csv')?.addEventListener('click', () => {
    const csvRows = [['Ticket', 'Fecha', 'Local', 'Subtotal', 'Descuento', 'Total', 'Estado']];
    state.ventas.filter((v) => v.estado === 'COMPLETADA').forEach((v) => {
      csvRows.push([v.numero_ticket, v.fecha_venta, byId(state.locales, v.local_id).short, v.subtotal.toFixed(2), v.descuento.toFixed(2), v.total.toFixed(2), v.estado]);
    });
    const blob = new Blob([csvRows.map((r) => r.join(',')).join('\n')], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'reporte_ventas_machis.csv';
    a.click();
    announce('Reporte CSV descargado');
  });
  $('rep-print-pdf')?.addEventListener('click', () => window.print());

  // Usuarios
  $('usr-new-btn')?.addEventListener('click', () => {
    $('usr-local').innerHTML = `<option value="">Global (Administrador)</option>${state.locales.map((l) => `<option value="${l.id}">${l.short}</option>`).join('')}`;
    $('user-form-error').hidden = true;
    $('user-dialog').showModal();
  });
  document.querySelectorAll('[data-unlock-user]').forEach((b) => {
    b.addEventListener('click', () => {
      const u = byId(state.usuarios, b.dataset.unlockUser);
      u.bloqueado = false;
      u.intentos_fallidos = 0;
      addAudit('DESBLOQUEAR_USUARIO', 'usuarios', u.id, `Cuenta ${u.username} desbloqueada por Admin`);
      announce(`Cuenta ${u.username} desbloqueada`);
      render();
    });
  });
  document.querySelectorAll('[data-toggle-user]').forEach((b) => {
    b.addEventListener('click', () => {
      const u = byId(state.usuarios, b.dataset.toggleUser);
      u.activo = !u.activo;
      addAudit(u.activo ? 'REACTIVAR_USUARIO' : 'DESACTIVAR_USUARIO', 'usuarios', u.id, `Estado activo=${u.activo} en ${u.username}`);
      announce(`Usuario ${u.username} ${u.activo ? 'reactivado' : 'desactivado'}`);
      render();
    });
  });
}

function bindPublicEvents() {
  $('pub-staff-btn').addEventListener('click', () => navigate(currentUser() ? 'dashboard' : 'login'));
  $('pub-q').addEventListener('input', (e) => { state.pubFilters.q = e.target.value; render(); const inp = $('pub-q'); inp.focus(); inp.setSelectionRange(inp.value.length, inp.value.length); });
  ['pub-cat', 'pub-talla', 'pub-color'].forEach((id) => {
    const key = { 'pub-cat': 'cat', 'pub-talla': 'talla', 'pub-color': 'color' }[id];
    $(id).addEventListener('change', (e) => { state.pubFilters[key] = e.target.value; render(); });
  });
  document.querySelectorAll('[data-public-detail]').forEach((b) => {
    b.addEventListener('click', () => openPublicDetailModal(Number(b.dataset.publicDetail)));
  });
}

function bindLoginEvents() {
  $('login-to-public')?.addEventListener('click', () => navigate('catalogo'));
  $('toggle-pwd-btn')?.addEventListener('click', () => {
    const inp = $('login-password');
    const isPwd = inp.type === 'password';
    inp.type = isPwd ? 'text' : 'password';
    $('toggle-pwd-btn').textContent = isPwd ? 'Ocultar' : 'Mostrar';
  });
  $('login-form')?.addEventListener('submit', (e) => {
    e.preventDefault();
    const uname = $('login-username').value.trim();
    const pwd = $('login-password').value;
    const errEl = $('login-error');
    const usr = state.usuarios.find((u) => u.username === uname);
    if (!usr || !usr.activo) {
      errEl.textContent = 'Credenciales inválidas.';
      errEl.hidden = false;
      return;
    }
    if (usr.bloqueado) {
      addAudit('LOGIN_BLOCKED_ATTEMPT', 'usuarios', usr.id, `Intento en cuenta bloqueada (${usr.username})`);
      errEl.textContent = 'Cuenta bloqueada tras 3 intentos fallidos. Contacte al Administrador.';
      errEl.hidden = false;
      return;
    }
    if (usr.pwd !== pwd) {
      usr.intentos_fallidos += 1;
      if (usr.intentos_fallidos >= 3) usr.bloqueado = true;
      addAudit('LOGIN_FAILED', 'usuarios', usr.id, `Intento fallido #${usr.intentos_fallidos} para ${usr.username}`);
      errEl.textContent = usr.bloqueado
        ? 'Cuenta bloqueada al 3er intento fallido consecutivo. Contacte al Administrador.'
        : 'Credenciales inválidas.';
      errEl.hidden = false;
      return;
    }
    usr.intentos_fallidos = 0;
    state.currentUserId = usr.id;
    addAudit('LOGIN_SUCCESS', 'usuarios', usr.id, `Inicio de sesión (${usr.rol})`);
    announce(`Bienvenido, ${usr.nombre_completo}`);
    navigate(usr.rol === 'ADMINISTRADOR' ? 'dashboard' : 'pos');
  });
}

// Modals Opening & Submission
function openProductModal(productId) {
  const isEdit = Boolean(productId);
  $('product-dialog-title').textContent = isEdit ? 'Editar Prenda Base' : 'Registrar Nueva Prenda';
  $('prod-edit-id').value = productId || '';
  $('prod-categoria').innerHTML = state.categorias.map((c) => `<option value="${c.id}">${c.nombre}</option>`).join('');
  $('prod-marca').innerHTML = state.marcas.map((m) => `<option value="${m.id}">${m.nombre}</option>`).join('');
  $('prod-talla').innerHTML = state.tallas.map((t) => `<option value="${t.id}">${t.nombre}</option>`).join('');
  $('prod-color').innerHTML = state.colores.map((c) => `<option value="${c.id}">${c.nombre}</option>`).join('');

  const fs = $('prod-variant-fieldset');
  fs.hidden = isEdit;
  fs.querySelectorAll('input, select').forEach((el) => { el.disabled = isEdit; });

  if (isEdit) {
    const p = byId(state.productos, productId);
    $('prod-codigo').value = p.codigo_modelo;
    $('prod-nombre').value = p.nombre;
    $('prod-categoria').value = p.categoria_id;
    $('prod-marca').value = p.marca_id;
    $('prod-compra').value = p.precio_compra;
    $('prod-venta').value = p.precio_venta;
    $('prod-desc').value = p.descripcion;
  } else {
    $('product-form').reset();
    $('prod-stock-l1').value = 6;
    $('prod-stock-l2').value = 6;
    updateSkuPreview();
  }
  $('product-form-error').hidden = true;
  $('product-dialog').showModal();
}

function updateSkuPreview() {
  const cat = byId(state.categorias, $('prod-categoria').value);
  const col = byId(state.colores, $('prod-color').value);
  const tal = byId(state.tallas, $('prod-talla').value);
  const mod = ($('prod-codigo').value.trim() || 'MOD').toUpperCase();
  $('sku-preview-code').textContent = `${cat?.abbr || 'CAT'}-${mod}-${col?.abbr || 'COL'}-${tal?.nombre || 'T'}`;
}

function openKardexModal(prefill = {}) {
  $('kdx-variante').innerHTML = state.variantes.map((v) => {
    const d = variantDetails(v);
    return `<option value="${v.id}">${d.p.nombre} — ${d.talla.nombre} ${d.color.nombre} (${d.v.sku}) [L1:${d.l1} | L2:${d.l2}]</option>`;
  }).join('');
  $('kdx-local').innerHTML = state.locales.map((l) => `<option value="${l.id}">${l.short}</option>`).join('');
  $('kdx-local-destino').innerHTML = state.locales.map((l) => `<option value="${l.id}">${l.short}</option>`).join('');

  if (prefill.variante_id) $('kdx-variante').value = prefill.variante_id;
  if (prefill.tipo) $('kdx-tipo').value = prefill.tipo;
  if (prefill.local_id) $('kdx-local').value = prefill.local_id;
  $('kdx-local-destino').value = prefill.destino_id || ($('kdx-local').value === '1' ? '2' : '1');
  $('kdx-motivo').value = prefill.tipo === 'TRANSFERENCIA' ? 'Reposición inter-sucursal por alerta de stock mínimo' : '';
  $('kardex-form-error').hidden = true;
  syncKardexUi();
  $('kardex-dialog').showModal();
}

function syncKardexUi() {
  const isTransfer = $('kdx-tipo').value === 'TRANSFERENCIA';
  $('kdx-destino-wrap').hidden = !isTransfer;
  $('kdx-local-label').textContent = isTransfer ? 'Local Origen' : 'Local';
  const v = byId(state.variantes, $('kdx-variante').value);
  if (v) {
    $('kdx-stock-hint').textContent = `Existencia actual — Local 1: ${v.stock[1]} u. | Local 2: ${v.stock[2]} u.`;
  }
}

let checkoutPayments = [];
function openCheckoutModal() {
  const subtotal = state.cart.reduce((s, c) => s + c.precio * c.qty, 0);
  const total = Math.max(0, subtotal - (Number(state.posDiscount) || 0));
  checkoutPayments = [{ metodo_pago_id: 1, monto: total, monto_recibido: total, referencia: '' }];
  $('chk-local-name').textContent = byId(state.locales, state.activeLocalId).short;
  $('chk-total-label').textContent = money(total);
  $('checkout-form-error').hidden = true;
  renderPaymentRows(total);
  $('checkout-dialog').showModal();
}

function renderPaymentRows(total) {
  const container = $('payment-rows-container');
  container.innerHTML = checkoutPayments.map((p, idx) => `
    <div class="payment-row">
      <div class="field">
        <label for="pm-type-${idx}">Medio</label>
        <select id="pm-type-${idx}" data-pm-idx="${idx}" data-pm-field="metodo_pago_id">
          ${state.metodosPago.map((m) => `<option value="${m.id}" ${m.id === p.metodo_pago_id ? 'selected' : ''}>${m.nombre}</option>`).join('')}
        </select>
      </div>
      <div class="field">
        <label for="pm-amt-${idx}">Importe (S/)</label>
        <input id="pm-amt-${idx}" type="number" step="0.01" min="0.01" value="${p.monto}" data-pm-idx="${idx}" data-pm-field="monto">
      </div>
      <div class="field">
        <label for="pm-extra-${idx}">${p.metodo_pago_id === 1 ? 'Efectivo recibido (S/)' : 'N° operación / ref.'}</label>
        ${p.metodo_pago_id === 1
          ? `<input id="pm-extra-${idx}" type="number" step="0.01" min="0" value="${p.monto_recibido ?? p.monto}" data-pm-idx="${idx}" data-pm-field="monto_recibido">`
          : `<input id="pm-extra-${idx}" type="text" value="${p.referencia || ''}" placeholder="Ej. 482910" data-pm-idx="${idx}" data-pm-field="referencia">`
        }
      </div>
      ${checkoutPayments.length > 1 ? `<button type="button" class="btn btn-ghost btn-sm" data-pm-del="${idx}" aria-label="Quitar medio">✕</button>` : '<span></span>'}
    </div>
  `).join('');

  container.querySelectorAll('[data-pm-field]').forEach((el) => {
    const handler = () => {
      const idx = Number(el.dataset.pmIdx);
      const fld = el.dataset.pmField;
      checkoutPayments[idx][fld] = fld === 'referencia' ? el.value : Number(el.value);
      if (fld === 'metodo_pago_id') {
        if (checkoutPayments[idx].metodo_pago_id === 1) checkoutPayments[idx].monto_recibido = checkoutPayments[idx].monto;
        renderPaymentRows(total);
        return;
      }
      updateCheckoutTotals(total);
    };
    el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', handler);
  });
  container.querySelectorAll('[data-pm-del]').forEach((b) => {
    b.addEventListener('click', () => { checkoutPayments.splice(Number(b.dataset.pmDel), 1); renderPaymentRows(total); });
  });
  updateCheckoutTotals(total);
}

function updateCheckoutTotals(total) {
  const sum = checkoutPayments.reduce((s, p) => s + (Number(p.monto) || 0), 0);
  const change = checkoutPayments.reduce((s, p) => p.metodo_pago_id === 1 ? s + Math.max(0, (Number(p.monto_recibido) || 0) - (Number(p.monto) || 0)) : s, 0);
  $('chk-sum-label').textContent = money(sum);
  $('chk-change-label').textContent = money(change);
}

function openTicketModal(saleId) {
  const s = byId(state.ventas, saleId);
  const loc = byId(state.locales, s.local_id);
  $('ticket-dialog-body').innerHTML = `
    <div class="receipt-paper">
      <div class="receipt-center">
        <strong>MACHI'S — INDUMENTARIA MASCULINA</strong><br>
        <span>${loc.nombre}</span><br>
        <span>Ticket Interno: <strong>${s.numero_ticket}</strong></span><br>
        <span>${s.fecha_venta} · Estado: ${s.estado}</span>
      </div>
      <div class="receipt-divider"></div>
      ${s.items.map((it) => {
        const det = variantDetails(byId(state.variantes, it.variante_id));
        return `<div style="display:flex;justify-content:space-between;gap:8px;"><span>${it.cantidad}x ${det.p.nombre} (${det.talla.nombre})</span><span>${money(it.subtotal)}</span></div>`;
      }).join('')}
      <div class="receipt-divider"></div>
      <div style="display:flex;justify-content:space-between;"><span>Subtotal:</span><span>${money(s.subtotal)}</span></div>
      <div style="display:flex;justify-content:space-between;"><span>Descuento:</span><span>- ${money(s.descuento)}</span></div>
      <div style="display:flex;justify-content:space-between;font-weight:700;"><span>TOTAL:</span><span>${money(s.total)}</span></div>
      <div class="receipt-divider"></div>
      <div><strong>Pagos declarados:</strong> ${s.pagos.map((p) => `${byId(state.metodosPago, p.metodo_pago_id).nombre} ${money(p.monto)}${p.vuelto > 0 ? ` (Vuelto ${money(p.vuelto)})` : ''}`).join(' | ')}</div>
      ${s.motivo_anulacion ? `<div style="color:#991B1B;"><strong>Motivo anulación:</strong> ${s.motivo_anulacion}</div>` : ''}
      <div class="receipt-legal">Comprobante de control interno — Sin validez tributaria ante SUNAT (RF-76)</div>
    </div>
  `;
  const waText = encodeURIComponent(`Hola, adjuntamos tu comprobante interno ${s.numero_ticket} de Machi's por ${money(s.total)}. ¡Gracias por tu preferencia!`);
  $('ticket-dialog-footer').innerHTML = `
    <a class="btn btn-secondary" target="_blank" rel="noopener" href="https://wa.me/?text=${waText}">Enviar por WhatsApp</a>
    <button type="button" class="btn btn-secondary" onclick="window.print()">Imprimir 80mm / PDF</button>
    <button type="button" class="btn btn-primary" data-close-dialog="ticket-dialog">Listo</button>
  `;
  $('ticket-dialog-footer').querySelector('[data-close-dialog]').addEventListener('click', () => $('ticket-dialog').close());
  $('ticket-dialog').showModal();
}

function openVoidModal(saleId) {
  const s = byId(state.ventas, saleId);
  $('void-sale-id').value = saleId;
  $('void-sale-summary').textContent = `Ticket ${s.numero_ticket} emitido el ${s.fecha_venta} por ${money(s.total)}.`;
  $('void-motivo').value = '';
  $('void-password').value = '';
  $('void-form-error').hidden = true;
  $('void-dialog').showModal();
}

function openPublicDetailModal(productId) {
  const p = byId(state.productos, productId);
  const cat = byId(state.categorias, p.categoria_id);
  const marca = byId(state.marcas, p.marca_id);
  const vars = state.variantes.filter((v) => v.producto_id === p.id).map(variantDetails);
  const waMsg = encodeURIComponent(`Hola Machi's, consulto disponibilidad de "${p.nombre}" (${money(p.precio_venta)}).`);
  $('public-detail-title').textContent = p.nombre;
  $('public-detail-body').innerHTML = `
    <div class="form-grid-2" style="align-items:center;">
      <div class="garment-visual" style="border-radius:var(--radius-sm);">${garmentSvg(cat.silueta, vars[0]?.color.hex)}</div>
      <div style="display:flex;flex-direction:column;gap:10px;">
        <span class="text-muted">${marca.nombre} · ${cat.nombre}</span>
        <strong class="price-tag" style="font-size:1.5rem;">${money(p.precio_venta)}</strong>
        <p>${p.descripcion}</p>
        <div class="callout-info">Consulta de disponibilidad física en tienda (catálogo informativo, sin venta online).</div>
      </div>
    </div>
    <div tabindex="0" role="region" aria-label="Stock físico por variante y tienda" class="table-wrapper">
      <table class="data-table">
        <thead>
          <tr><th scope="col">Talla</th><th scope="col">Color</th><th scope="col" class="num-col">Local 1 (San Martín)</th><th scope="col" class="num-col">Local 2 (Bolognesi)</th></tr>
        </thead>
        <tbody>
          ${vars.map((d) => `
            <tr>
              <th scope="row">${d.talla.nombre}</th>
              <td data-label="Color"><span style="display:inline-flex;align-items:center;gap:6px;"><span class="swatch" style="background:${d.color.hex}"></span>${d.color.nombre}</span></td>
              <td data-label="San Martín" class="num-col">${d.l1 > 0 ? `<span class="badge badge-ok">${d.l1} disp.</span>` : '<span class="badge badge-danger">Agotado</span>'}</td>
              <td data-label="Bolognesi" class="num-col">${d.l2 > 0 ? `<span class="badge badge-ok">${d.l2} disp.</span>` : '<span class="badge badge-danger">Agotado</span>'}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>
    <div class="modal-footer" style="padding:8px 0 0;">
      <a class="btn btn-primary" target="_blank" rel="noopener" href="https://wa.me/51952000000?text=${waMsg}">Consultar por WhatsApp</a>
    </div>
  `;
  $('public-detail-dialog').showModal();
}

// Persistent Dialog Form Listeners
function bindStaticModals() {
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-close-dialog]');
    if (btn) $(btn.dataset.closeDialog)?.close();
  });

  ['prod-codigo', 'prod-categoria', 'prod-talla', 'prod-color'].forEach((id) => {
    $(id).addEventListener('input', updateSkuPreview);
    $(id).addEventListener('change', updateSkuPreview);
  });

  $('product-form').addEventListener('submit', (e) => {
    e.preventDefault();
    const err = $('product-form-error');
    const editId = $('prod-edit-id').value;
    const codigo = $('prod-codigo').value.trim().toUpperCase();
    const nombre = $('prod-nombre').value.trim();
    const pc = Number($('prod-compra').value);
    const pv = Number($('prod-venta').value);
    if (!codigo || !nombre || pc <= 0 || pv <= pc) {
      err.textContent = 'Verifica código, nombre y que el precio de venta sea estrictamente mayor al precio de compra.';
      err.hidden = false;
      return;
    }
    if (editId) {
      const p = byId(state.productos, editId);
      Object.assign(p, {
        codigo_modelo: codigo,
        nombre,
        categoria_id: Number($('prod-categoria').value),
        marca_id: Number($('prod-marca').value),
        precio_compra: pc,
        precio_venta: pv,
        descripcion: $('prod-desc').value.trim(),
      });
      addAudit('UPDATE_PRODUCTO', 'productos', p.id, `Actualizada prenda ${p.nombre} (${money(pv)})`);
      announce(`Prenda ${p.nombre} actualizada`);
    } else {
      const newId = Math.max(...state.productos.map((x) => x.id)) + 1;
      const catId = Number($('prod-categoria').value);
      const tallaId = Number($('prod-talla').value);
      const colorId = Number($('prod-color').value);
      const s1 = Number($('prod-stock-l1').value);
      const s2 = Number($('prod-stock-l2').value);
      const sku = `${byId(state.categorias, catId).abbr}-${codigo}-${byId(state.colores, colorId).abbr}-${byId(state.tallas, tallaId).nombre}`;
      state.productos.unshift({
        id: newId, categoria_id: catId, marca_id: Number($('prod-marca').value),
        codigo_modelo: codigo, nombre, descripcion: $('prod-desc').value.trim() || 'Prenda nueva de colección.',
        precio_compra: pc, precio_venta: pv, activo: true,
      });
      const vid = Math.max(...state.variantes.map((x) => x.id)) + 1;
      state.variantes.unshift({ id: vid, producto_id: newId, talla_id: tallaId, color_id: colorId, sku, stock: { 1: s1, 2: s2 }, stock_min: { 1: 4, 2: 4 } });
      addAudit('CREATE_PRODUCTO', 'productos', newId, `Nueva prenda ${nombre} (${sku}) L1=${s1}, L2=${s2}`);
      announce(`Prenda ${nombre} registrada`);
    }
    $('product-dialog').close();
    render();
  });

  ['kdx-variante', 'kdx-tipo'].forEach((id) => $(id).addEventListener('change', syncKardexUi));
  $('kardex-form').addEventListener('submit', (e) => {
    e.preventDefault();
    const err = $('kardex-form-error');
    const vid = Number($('kdx-variante').value);
    const tipo = $('kdx-tipo').value;
    const qty = Number($('kdx-cantidad').value);
    const localId = Number($('kdx-local').value);
    const destId = Number($('kdx-local-destino').value);
    const motivo = $('kdx-motivo').value.trim();
    const v = byId(state.variantes, vid);
    const u = currentUser();

    if (qty <= 0 || motivo.length < 10) {
      err.textContent = 'Ingresa una cantidad positiva y un motivo de al menos 10 caracteres.';
      err.hidden = false;
      return;
    }

    if (tipo === 'TRANSFERENCIA') {
      if (localId === destId) { err.textContent = 'El local origen y destino deben ser distintos.'; err.hidden = false; return; }
      const antO = v.stock[localId] || 0;
      if (antO < qty) { err.textContent = `Stock insuficiente en local origen (${antO} u.).`; err.hidden = false; return; }
      const antD = v.stock[destId] || 0;
      v.stock[localId] = antO - qty;
      v.stock[destId] = antD + qty;
      const baseId = (state.kardex[0]?.id || 100) + 1;
      state.kardex.unshift(
        { id: baseId + 1, fecha: nowStamp(), local_id: destId, variante_id: vid, usuario: u.username, tipo_ajuste: 'TRANSFERENCIA_ENTRADA', cantidad: qty, stock_anterior: antD, stock_resultante: v.stock[destId], motivo },
        { id: baseId, fecha: nowStamp(), local_id: localId, variante_id: vid, usuario: u.username, tipo_ajuste: 'TRANSFERENCIA_SALIDA', cantidad: -qty, stock_anterior: antO, stock_resultante: v.stock[localId], motivo },
      );
      addAudit('TRANSFERENCIA_KARDEX', 'ajustes_inventario', baseId, `${qty} u. ${v.sku} L${localId}→L${destId}`);
    } else {
      const ant = v.stock[localId] || 0;
      const delta = tipo === 'SALIDA_MERMA' ? -qty : qty;
      if (ant + delta < 0) { err.textContent = `Stock resultante negativo no permitido (actual: ${ant} u.).`; err.hidden = false; return; }
      v.stock[localId] = ant + delta;
      const kid = (state.kardex[0]?.id || 100) + 1;
      state.kardex.unshift({ id: kid, fecha: nowStamp(), local_id: localId, variante_id: vid, usuario: u.username, tipo_ajuste: tipo, cantidad: delta, stock_anterior: ant, stock_resultante: v.stock[localId], motivo });
      addAudit('AJUSTE_KARDEX', 'ajustes_inventario', kid, `${tipo} ${delta} u. ${v.sku} en L${localId}`);
    }
    announce('Movimiento de Kardex registrado correctamente');
    $('kardex-dialog').close();
    render();
  });

  $('add-payment-row-btn').addEventListener('click', () => {
    const subtotal = state.cart.reduce((s, c) => s + c.precio * c.qty, 0);
    const total = Math.max(0, subtotal - (Number(state.posDiscount) || 0));
    const sum = checkoutPayments.reduce((s, p) => s + (Number(p.monto) || 0), 0);
    const rem = Math.max(1, Number((total - sum).toFixed(2)));
    checkoutPayments.push({ metodo_pago_id: 2, monto: rem, monto_recibido: null, referencia: '' });
    renderPaymentRows(total);
  });

  $('checkout-form').addEventListener('submit', (e) => {
    e.preventDefault();
    const err = $('checkout-form-error');
    const subtotal = state.cart.reduce((s, c) => s + c.precio * c.qty, 0);
    const desc = Math.min(subtotal, Math.max(0, Number(state.posDiscount) || 0));
    const total = Number((subtotal - desc).toFixed(2));
    const sum = Number(checkoutPayments.reduce((s, p) => s + (Number(p.monto) || 0), 0).toFixed(2));
    if (Math.abs(sum - total) > 0.01) {
      err.textContent = `La suma declarada (${money(sum)}) debe coincidir con el total (${money(total)}).`;
      err.hidden = false;
      return;
    }
    const invalidCash = checkoutPayments.some((p) => p.metodo_pago_id === 1 && (Number(p.monto_recibido) || 0) < p.monto);
    if (invalidCash) {
      err.textContent = 'El efectivo recibido no puede ser menor al importe en efectivo.';
      err.hidden = false;
      return;
    }
    // Check stock and deduct atomically
    for (const c of state.cart) {
      const v = byId(state.variantes, c.variante_id);
      if ((v.stock[state.activeLocalId] || 0) < c.qty) {
        err.textContent = `Stock insuficiente para ${v.sku}.`;
        err.hidden = false;
        return;
      }
    }
    state.cart.forEach((c) => { byId(state.variantes, c.variante_id).stock[state.activeLocalId] -= c.qty; });

    const newSaleId = (state.ventas[0]?.id || 0) + state.ventas.length + 1;
    const seqNum = String(145 + state.ventas.length).padStart(6, '0');
    const ticket = `TICK-L${state.activeLocalId}-${seqNum}`;
    const sale = {
      id: newSaleId, numero_ticket: ticket, client_uuid: null, local_id: state.activeLocalId, usuario_id: state.currentUserId,
      fecha_venta: nowStamp(), subtotal, descuento: desc, total, estado: 'COMPLETADA',
      motivo_anulacion: null, anulado_por: null, anulado_en: null,
      items: state.cart.map((c) => ({ variante_id: c.variante_id, cantidad: c.qty, precio_unitario: c.precio, costo_unitario: c.costo, subtotal: c.precio * c.qty })),
      pagos: checkoutPayments.map((p) => ({
        metodo_pago_id: p.metodo_pago_id, monto: Number(p.monto),
        monto_recibido: p.metodo_pago_id === 1 ? Number(p.monto_recibido) : null,
        vuelto: p.metodo_pago_id === 1 ? Math.max(0, Number(p.monto_recibido) - Number(p.monto)) : 0,
        referencia: p.referencia || null,
      })),
    };
    state.ventas.unshift(sale);
    addAudit('CREATE_VENTA', 'ventas', newSaleId, `${ticket} por ${money(total)}`);
    state.cart = [];
    state.posDiscount = 0;
    $('checkout-dialog').close();
    announce(`Venta ${ticket} registrada`);
    render();
    openTicketModal(newSaleId);
  });

  $('void-form').addEventListener('submit', (e) => {
    e.preventDefault();
    const err = $('void-form-error');
    const sale = byId(state.ventas, $('void-sale-id').value);
    const motivo = $('void-motivo').value.trim();
    const pwd = $('void-password').value;
    const admin = currentUser();
    if (!admin || admin.rol !== 'ADMINISTRADOR' || pwd !== admin.pwd) {
      err.textContent = 'Contraseña de Administrador incorrecta. Anulación rechazada.';
      err.hidden = false;
      return;
    }
    if (motivo.length < 5) {
      err.textContent = 'Ingresa un motivo de al menos 5 caracteres.';
      err.hidden = false;
      return;
    }
    sale.estado = 'ANULADA';
    sale.motivo_anulacion = motivo;
    sale.anulado_por = admin.id;
    sale.anulado_en = nowStamp();
    sale.items.forEach((it) => {
      const v = byId(state.variantes, it.variante_id);
      const ant = v.stock[sale.local_id] || 0;
      v.stock[sale.local_id] = ant + it.cantidad;
      state.kardex.unshift({
        id: (state.kardex[0]?.id || 100) + 1, fecha: nowStamp(), local_id: sale.local_id,
        variante_id: it.variante_id, usuario: admin.username, tipo_ajuste: 'ANULACION_VENTA',
        cantidad: it.cantidad, stock_anterior: ant, stock_resultante: v.stock[sale.local_id],
        motivo: `Restitución por anulación de ${sale.numero_ticket}: ${motivo}`,
      });
    });
    addAudit('ANULAR_VENTA', 'ventas', sale.id, `${sale.numero_ticket} anulada y stock restituido`);
    $('void-dialog').close();
    announce(`Ticket ${sale.numero_ticket} anulado y stock restituido`);
    render();
  });

  $('catalog-form').addEventListener('submit', (e) => {
    e.preventDefault();
    const kind = $('cat-kind').value;
    const name = $('cat-name').value.trim();
    const err = $('catalog-form-error');
    if (!name || state[kind].some((x) => x.nombre.toLowerCase() === name.toLowerCase())) {
      err.textContent = 'Ingresa un nombre único que no exista en este catálogo.';
      err.hidden = false;
      return;
    }
    const newId = Math.max(0, ...state[kind].map((x) => x.id)) + 1;
    const entry = { id: newId, nombre: name, abbr: name.slice(0, 3).toUpperCase() };
    if (kind === 'colores') entry.hex = $('cat-hex').value;
    if (kind === 'categorias') entry.silueta = 'shirt';
    if (kind === 'metodosPago') entry.activo = true;
    state[kind].push(entry);
    addAudit('CREATE_CATALOGO', kind, newId, `Nuevo valor "${name}" en ${kind}`);
    $('catalog-dialog').close();
    announce(`Elemento "${name}" agregado al catálogo`);
    render();
  });

  $('user-form').addEventListener('submit', (e) => {
    e.preventDefault();
    const err = $('user-form-error');
    const nombre = $('usr-nombre').value.trim();
    const dni = $('usr-dni').value.trim();
    const username = $('usr-username').value.trim();
    const rol = $('usr-rol').value;
    const local_id = $('usr-local').value ? Number($('usr-local').value) : null;
    const pwd = $('usr-pwd').value;
    if (!nombre || dni.length < 8 || !username || pwd.length < 8) {
      err.textContent = 'Completa todos los campos obligatorios (DNI >= 8, clave >= 8).';
      err.hidden = false;
      return;
    }
    if (state.usuarios.some((u) => u.username === username || u.documento_identidad === dni)) {
      err.textContent = 'El usuario o DNI ya se encuentra registrado.';
      err.hidden = false;
      return;
    }
    const newId = Math.max(...state.usuarios.map((x) => x.id)) + 1;
    state.usuarios.push({ id: newId, local_id, nombre_completo: nombre, documento_identidad: dni, username, pwd, rol, intentos_fallidos: 0, bloqueado: false, activo: true });
    addAudit('CREATE_USUARIO', 'usuarios', newId, `Nueva cuenta ${username} (${rol})`);
    $('user-dialog').close();
    announce(`Usuario ${username} registrado`);
    render();
  });
}

// Init
setupDialogFallbacks();
bindStaticModals();
render();
