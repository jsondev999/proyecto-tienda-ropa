// SYSELL Web v2.0 — Machi's (Maquetación Interactiva Fiel sin Botones de Simulación ni Salidas Externas)
// Datos y reglas alineadas a database/schema.sql, database/seeds.sql y docs/api/openapi.yaml

(() => {
  'use strict';

  const VALID_ROUTES = [
    'dashboard', 'pos', 'inventario', 'kardex', 'ventas',
    'catalogos', 'reportes', 'auditoria', 'usuarios', 'catalogo', 'login',
  ];

  const state = {
    route: 'dashboard',
    currentUserId: 1,   // Inicia autenticado como Administrador General (admin)
    activeLocalId: 1,   // Local 1: Av. San Martín 450
    activeCatalogTab: 'categorias',
    selectedPresetId: null,
    cart: [],
    posDiscount: 0,
    posCat: '',
    invFilters: { q: '', cat: '', marca: '', talla: '', color: '', estado: '', min: '', max: '' },
    kdxFilters: { local: '', tipo: '', q: '' },
    salesFilters: { q: '', estado: '', local: '' },
    repFilters: { local: '', cat: '' },
    audFilters: { q: '', accion: '' },
    posQuery: '',
    pubFilters: { q: '', cat: '', talla: '', color: '' },
    publicCardColors: {},

    locales: [
      { id: 1, nombre: 'Local 1 — Av. San Martín 450', short: 'Local 1 (San Martín)', direccion: 'Av. San Martín N° 450, Tacna', horario: 'Lun–Sáb 9:30 a. m. – 8:30 p. m.', telefono: '052-412345' },
      { id: 2, nombre: 'Local 2 — Av. Bolognesi 820', short: 'Local 2 (Bolognesi)', direccion: 'Av. Bolognesi N° 820, Tacna', horario: 'Lun–Dom 10:00 a. m. – 9:00 p. m.', telefono: '052-429876' },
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
      { id: 1, categoria_id: 1, marca_id: 1, codigo_modelo: 'OXF01', nombre: 'Camisa Oxford Slim Fit', descripcion: 'Algodón peinado 100 %, cuello clásico abotonado y puño ajustable.', precio_compra: 48.00, precio_venta: 95.00, activo: true },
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
      { id: 1, nombre_reporte: 'Comparativo Diario Ambas Sedes', filtros_json: { local: '', cat: '', etiqueta: 'Ambas sedes · Todas' } },
      { id: 2, nombre_reporte: 'Desempeño Local 1 — Av. San Martín', filtros_json: { local: '1', cat: '', etiqueta: 'Solo Local 1' } },
      { id: 3, nombre_reporte: 'Desempeño Local 2 — Av. Bolognesi', filtros_json: { local: '2', cat: '', etiqueta: 'Solo Local 2' } },
      { id: 4, nombre_reporte: 'Camisas de Vestir (Ambas Sedes)', filtros_json: { local: '', cat: '1', etiqueta: 'Cat. Camisas' } },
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
  const escapeHtml = (val) => String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

  const initials = (name) => String(name || 'U')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p[0].toUpperCase())
    .join('');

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
    if (estado === 'Agotado' || estado === 'ANULADA' || estado === 'Bloqueado') return `<span class="badge badge-danger">${escapeHtml(estado)}</span>`;
    if (estado === 'Stock Bajo') return `<span class="badge badge-warn">${escapeHtml(estado)}</span>`;
    return `<span class="badge badge-ok">${escapeHtml(estado)}</span>`;
  }

  function announce(msg) {
    $('live-announcer').textContent = msg;
    const container = $('toast-container');
    while (container.children.length >= 1) {
      container.firstElementChild.remove();
    }
    const t = document.createElement('div');
    t.className = 'toast';
    t.textContent = msg;
    container.appendChild(t);
    setTimeout(() => t.remove(), 2800);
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

  function bindLiveInput(id, setter) {
    const el = $(id);
    if (!el) return;
    el.addEventListener('input', (e) => {
      const start = e.target.selectionStart;
      const end = e.target.selectionEnd;
      setter(e.target.value);
      render();
      const fresh = $(id);
      if (fresh) {
        fresh.focus();
        if (typeof start === 'number' && typeof end === 'number' && fresh.type !== 'number') {
          try { fresh.setSelectionRange(start, end); } catch (_) {}
        }
      }
    });
  }

  function navIcon(id) {
    const icons = {
      dashboard: '<path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>',
      pos: '<path d="M4 5h16a1 1 0 0 1 1 1v4H3V6a1 1 0 0 1 1-1zm-1 7h18v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-6zm3 3v2h4v-2H6z"/>',
      inventario: '<path d="M3 7l9-4 9 4-9 4-9-4zm0 5l9 4 9-4m-18 5l9 4 9-4"/>',
      kardex: '<path d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/>',
      ventas: '<path d="M9 5H7a2 2 0 0 0-2 2v12l3-2 2 2 2-2 2 2 3-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/>',
      catalogos: '<path d="M4 6h16M4 12h10M4 18h16M18 10l2 2-2 2"/>',
      reportes: '<path d="M4 19h16M7 16V9m5 7V5m5 11v-5"/>',
      auditoria: '<path d="M12 3l7 4v5c0 5-3.5 8.5-7 9-3.5-.5-7-4-7-9V7l7-4zm-2 9l2 2 4-4"/>',
      usuarios: '<path d="M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1m7-9a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zm11 9v-1a3 3 0 0 0-2.5-2.96M16 3.13a3.5 3.5 0 0 1 0 6.74"/>',
    };
    const body = icons[id] || icons.dashboard;
    return `<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">${body}</svg>`;
  }

  function garmentSvg(silueta, hex) {
    const fill = hex || '#0F3D5E';
    const light = ['#f9fafb', '#decdb0', '#7db5dc'].includes(fill.toLowerCase());
    const stroke = light ? '#64748B' : '#111827';
    const accent = light ? 'rgba(15, 61, 94, 0.30)' : 'rgba(255, 255, 255, 0.24)';
    const shadow = '<ellipse cx="40" cy="75" rx="22" ry="3.2" fill="rgba(16, 36, 55, 0.12)"/>';
    const paths = {
      shirt: `<path d="M24 12 L34 10 L40 16 L46 10 L56 12 L72 28 L64 38 L58 32 L58 70 L22 70 L22 32 L16 38 L8 28 Z" fill="${fill}" stroke="${stroke}" stroke-width="2" stroke-linejoin="round"/><path d="M34 10 L40 22 L46 10 M40 22 L40 70" fill="none" stroke="${stroke}" stroke-width="1.5"/><path d="M46 28 h7 v8 h-7 z" fill="none" stroke="${accent}" stroke-width="1.3"/>`,
      pants: `<path d="M24 10 L56 10 L60 72 L45 72 L40 34 L35 72 L20 72 Z" fill="${fill}" stroke="${stroke}" stroke-width="2" stroke-linejoin="round"/><line x1="25" y1="16" x2="55" y2="16" stroke="${accent}" stroke-width="1.5"/>`,
      polo: `<path d="M24 12 L34 12 L40 18 L46 12 L56 12 L70 26 L61 36 L56 30 L56 70 L24 70 L24 30 L19 36 L10 26 Z" fill="${fill}" stroke="${stroke}" stroke-width="2" stroke-linejoin="round"/><path d="M33 12 L40 24 L47 12" fill="none" stroke="${stroke}" stroke-width="1.5"/>`,
      jacket: `<path d="M22 12 L35 10 L40 15 L45 10 L58 12 L72 30 L64 42 L58 34 L58 70 L22 70 L22 34 L16 42 L8 30 Z" fill="${fill}" stroke="${stroke}" stroke-width="2" stroke-linejoin="round"/><line x1="40" y1="15" x2="40" y2="70" stroke="${stroke}" stroke-width="2"/><line x1="27" y1="45" x2="34" y2="52" stroke="${accent}" stroke-width="1.6"/><line x1="53" y1="45" x2="46" y2="52" stroke="${accent}" stroke-width="1.6"/>`,
      shorts: `<path d="M22 14 L58 14 L62 52 L45 52 L40 32 L35 52 L18 52 Z" fill="${fill}" stroke="${stroke}" stroke-width="2" stroke-linejoin="round"/><line x1="23" y1="20" x2="57" y2="20" stroke="${accent}" stroke-width="1.4"/>`,
      blazer: `<path d="M22 12 L34 10 L40 28 L46 10 L58 12 L72 32 L63 42 L58 35 L58 70 L22 70 L22 35 L17 42 L8 32 Z" fill="${fill}" stroke="${stroke}" stroke-width="2" stroke-linejoin="round"/><path d="M34 10 L40 34 L46 10" fill="none" stroke="${stroke}" stroke-width="1.8"/><circle cx="40" cy="43" r="1.8" fill="${accent}"/><circle cx="40" cy="54" r="1.8" fill="${accent}"/>`,
    };
    return `<svg role="img" aria-label="Ilustración referencial de prenda" viewBox="0 0 80 80" width="98" height="98">${shadow}${paths[silueta] || paths.shirt}</svg>`;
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

  // Role guard + grouped nav
  function navItemsForUser(user) {
    const items = [];
    if (user.rol === 'ADMINISTRADOR') {
      items.push({ id: 'dashboard', label: 'Resumen General', group: 'Operación' });
    }
    items.push({ id: 'pos', label: 'Mostrador POS', group: 'Operación' });
    items.push({ id: 'inventario', label: 'Inventario Multilocal', group: 'Operación' });
    if (user.rol === 'ADMINISTRADOR') {
      items.push({ id: 'kardex', label: 'Movimientos (Kardex)', group: 'Operación' });
    }
    items.push({ id: 'ventas', label: 'Historial de Ventas', group: 'Operación' });
    if (user.rol === 'ADMINISTRADOR') {
      items.push({ id: 'catalogos', label: 'Catálogos Maestros', group: 'Gestión' });
      items.push({ id: 'reportes', label: 'Reportes e Ingresos', group: 'Gestión' });
      items.push({ id: 'auditoria', label: 'Auditoría', group: 'Gestión' });
      items.push({ id: 'usuarios', label: 'Usuarios', group: 'Gestión' });
    }
    return items;
  }

  function syncHash(route) {
    const target = `#${route}`;
    if (window.location.hash !== target) {
      try {
        history.replaceState(null, '', target);
      } catch (_) {
        window.location.hash = target;
      }
    }
  }

  function resolveRoute(candidate) {
    const user = currentUser();
    if (candidate === 'catalogo' || candidate === 'login') return candidate;
    if (!user) return 'login';
    const allowed = navItemsForUser(user).map((i) => i.id);
    return allowed.includes(candidate) ? candidate : allowed[0];
  }

  function navigate(route, pushHistory = true) {
    const user = currentUser();
    const resolved = resolveRoute(route);
    state.route = resolved;
    const tc = $('toast-container');
    if (tc) tc.textContent = '';
    if (user && user.rol === 'VENDEDOR' && user.local_id) state.activeLocalId = user.local_id;
    const targetHash = `#${resolved}`;
    if (pushHistory) {
      if (window.location.hash !== targetHash) {
        try {
          history.pushState(null, '', targetHash);
        } catch (_) {
          window.location.hash = targetHash;
        }
      }
    } else {
      syncHash(resolved);
    }
    render();
  }

  function renderNavMarkup(navItems) {
    const alertCount = state.variantes.map(variantDetails).filter((d) => d.estado !== 'Óptimo').length;
    const cartCount = state.cart.reduce((s, c) => s + c.qty, 0);
    const groups = Array.from(new Set(navItems.map((i) => i.group)));

    return groups.map((grp) => `
      <div class="nav-section-label">${escapeHtml(grp)}</div>
      ${navItems.filter((i) => i.group === grp).map((i) => {
        let pill = '';
        if (i.id === 'inventario' && alertCount > 0) pill = `<span class="nav-pill is-warn" title="Prendas con stock bajo o agotado">${alertCount}</span>`;
        if (i.id === 'pos' && cartCount > 0) pill = `<span class="nav-pill" title="Prendas en mostrador">${cartCount}</span>`;
        return `
          <button type="button" class="nav-item" data-nav="${i.id}" ${state.route === i.id ? 'aria-current="page"' : ''}>
            ${navIcon(i.id)}
            <span>${escapeHtml(i.label)}</span>
            ${pill}
          </button>
        `;
      }).join('')}
    `).join('');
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
      syncHash('login');
      render();
      return;
    }
    const navItems = navItemsForUser(user);
    if (!navItems.some((i) => i.id === state.route)) state.route = navItems[0].id;
    const activeItem = navItems.find((i) => i.id === state.route);
    document.title = `${activeItem.label} | SYSELL Web — Machi's`;

    const navHtml = renderNavMarkup(navItems);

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
            <span class="brand-mark"><span class="brand-crest" aria-hidden="true">M</span> Machi's</span>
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
              <button type="button" class="btn btn-secondary btn-sm menu-toggle" id="open-mobile-nav" aria-label="Abrir menú de navegación">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <span>Menú</span>
              </button>
              <div class="topbar-breadcrumb" aria-label="Ubicación actual">
                <span>SYSELL Web</span>
                <span aria-hidden="true">/</span>
                <strong>${escapeHtml(activeItem.label)}</strong>
              </div>
            </div>
            <div class="topbar-meta">
              ${user.rol === 'VENDEDOR'
                ? `<span class="badge badge-neutral">${escapeHtml(byId(state.locales, user.local_id).short)}</span>`
                : `<label class="visually-hidden" for="topbar-local-select">Local activo</label>
                   <select id="topbar-local-select" class="branch-select" aria-label="Local activo de trabajo">
                     ${state.locales.map((l) => `<option value="${l.id}" ${l.id === state.activeLocalId ? 'selected' : ''}>${escapeHtml(l.short)}</option>`).join('')}
                   </select>`
              }
              <div class="user-chip" title="${escapeHtml(user.nombre_completo)} (${escapeHtml(user.rol)})">
                <span class="user-avatar" aria-hidden="true">${escapeHtml(initials(user.nombre_completo))}</span>
                <span class="user-chip-name">${escapeHtml(user.username)}</span>
                <span class="badge badge-brand">${escapeHtml(user.rol)}</span>
              </div>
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
    const l1Pct = Math.round((l1Units / Math.max(totalUnits, 1)) * 100);
    const l2Pct = 100 - l1Pct;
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
          <div class="kpi-head"><span class="kpi-dot" aria-hidden="true"></span><span class="kpi-label">Mercadería Física Total</span></div>
          <strong class="kpi-value">${totalUnits} u.</strong>
          <span class="kpi-sub">Local 1: ${l1Units} u. · Local 2: ${l2Units} u.</span>
        </div>
        <div class="kpi-card kpi-warn">
          <div class="kpi-head"><span class="kpi-dot" aria-hidden="true"></span><span class="kpi-label">Prendas con Alerta de Stock</span></div>
          <strong class="kpi-value">${alerts.length}</strong>
          <span class="kpi-sub">${details.filter((d) => d.estado === 'Agotado').length} agotadas · ${details.filter((d) => d.estado === 'Stock Bajo').length} por reponer</span>
        </div>
        <div class="kpi-card kpi-ok">
          <div class="kpi-head"><span class="kpi-dot" aria-hidden="true"></span><span class="kpi-label">Ingresos Registrados Hoy</span></div>
          <strong class="kpi-value mono">${money(totalRevenue)}</strong>
          <span class="kpi-sub">${validSales.length} tickets completados (excl. anuladas)</span>
        </div>
        <div class="kpi-card kpi-bronze">
          <div class="kpi-head"><span class="kpi-dot" aria-hidden="true"></span><span class="kpi-label">Movimientos en Kardex</span></div>
          <strong class="kpi-value">${movesToday}</strong>
          <span class="kpi-sub">Entradas, mermas y traslados auditados</span>
        </div>
      </section>

      <section class="card" aria-labelledby="stock-balance-h">
        <div class="page-header">
          <h2 id="stock-balance-h">Distribución Física por Sucursal (Tacna)</h2>
          <span class="badge badge-neutral tabular">${totalUnits} prendas totales</span>
        </div>
        <div class="stacked-bar" role="img" aria-label="Local 1 concentra ${l1Pct}% del stock y Local 2 concentra ${l2Pct}%">
          <div class="stacked-seg-l1" style="width:${l1Pct}%"></div>
          <div class="stacked-seg-l2" style="width:${l2Pct}%"></div>
        </div>
        <div class="stacked-legend">
          <span class="legend-entry">
            <span class="swatch" style="background:var(--brand-primary)"></span>
            <span><strong>Local 1 — Av. San Martín:</strong> <span class="mono">${l1Units} u. (${l1Pct} %)</span></span>
          </span>
          <span class="legend-entry">
            <span class="swatch" style="background:var(--brand-bronze)"></span>
            <span><strong>Local 2 — Av. Bolognesi:</strong> <span class="mono">${l2Units} u. (${l2Pct} %)</span></span>
          </span>
        </div>
      </section>

      <div class="split-2">
        <section class="card" aria-labelledby="alerts-heading">
          <div class="page-header" style="margin-bottom:10px;">
            <h2 id="alerts-heading">Alertas y Sugerencias de Traslado (RF-77)</h2>
            <button type="button" class="btn btn-ghost btn-sm" data-nav="inventario">Ver todo</button>
          </div>
          <div class="divided-list">
            ${alerts.length === 0 ? '<p class="text-muted">Todo el inventario cumple sus umbrales mínimos en ambas sedes.</p>' : alerts.map((d) => {
              const canTransfer2to1 = d.l1 <= d.v.stock_min[1] && d.l2 > d.v.stock_min[2];
              const canTransfer1to2 = d.l2 <= d.v.stock_min[2] && d.l1 > d.v.stock_min[1];
              return `
                <div class="divided-row">
                  <div class="divided-row-main">
                    <strong>${escapeHtml(d.p.nombre)} (${escapeHtml(d.talla.nombre)} · ${escapeHtml(d.color.nombre)})</strong>
                    <div class="text-muted mono" style="font-size:0.8rem;">${escapeHtml(d.v.sku)} — L1: ${d.l1} u. | L2: ${d.l2} u.</div>
                  </div>
                  <div class="divided-row-actions">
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
          <div class="page-header" style="margin-bottom:10px;">
            <h2 id="recent-kdx-heading">Últimos Movimientos de Mercadería</h2>
            <button type="button" class="btn btn-ghost btn-sm" data-nav="kardex">Ver Kardex completo</button>
          </div>
          <div class="divided-list">
            ${state.kardex.slice(0, 5).map((k) => {
              const det = variantDetails(byId(state.variantes, k.variante_id));
              const loc = byId(state.locales, k.local_id);
              const sign = k.cantidad > 0 ? `+${k.cantidad}` : `${k.cantidad}`;
              return `
                <div class="divided-row">
                  <div class="divided-row-main">
                    <strong>${escapeHtml(det.p.nombre)} (${escapeHtml(det.talla.nombre)})</strong>
                    <div class="text-muted" style="font-size:0.8rem;">${escapeHtml(loc.short)} · ${escapeHtml(k.motivo)}</div>
                  </div>
                  <div class="divided-row-actions" style="flex-direction:column;align-items:flex-end;gap:3px;">
                    <span class="badge ${k.cantidad >= 0 ? 'badge-ok' : 'badge-warn'}">${escapeHtml(k.tipo_ajuste)} (${sign})</span>
                    <span class="text-muted mono" style="font-size:0.76rem;">${k.stock_anterior} → ${k.stock_resultante} u.</span>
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
    const hasFilters = Boolean(f.q || f.cat || f.marca || f.talla || f.color || f.estado || f.min || f.max);
    const rows = state.variantes.map(variantDetails).filter((d) => {
      if (f.q && !(`${d.v.sku} ${d.p.nombre} ${d.p.codigo_modelo} ${d.marca.nombre}`.toLowerCase().includes(f.q.toLowerCase()))) return false;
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
        <div class="filter-bar filter-bar-inv">
          <div class="field">
            <label for="inv-q">Buscar prenda, marca o SKU</label>
            <input id="inv-q" type="search" value="${escapeHtml(f.q)}" placeholder="Ej. OXF01, Camisa, CAM-…">
          </div>
          <div class="field">
            <label for="inv-cat">Categoría</label>
            <select id="inv-cat"><option value="">Todas</option>${state.categorias.map((c) => `<option value="${c.id}" ${f.cat === String(c.id) ? 'selected' : ''}>${escapeHtml(c.nombre)}</option>`).join('')}</select>
          </div>
          <div class="field">
            <label for="inv-marca">Marca</label>
            <select id="inv-marca"><option value="">Todas</option>${state.marcas.map((m) => `<option value="${m.id}" ${f.marca === String(m.id) ? 'selected' : ''}>${escapeHtml(m.nombre)}</option>`).join('')}</select>
          </div>
          <div class="field">
            <label for="inv-talla">Talla</label>
            <select id="inv-talla"><option value="">Todas</option>${state.tallas.map((t) => `<option value="${t.id}" ${f.talla === String(t.id) ? 'selected' : ''}>${escapeHtml(t.nombre)}</option>`).join('')}</select>
          </div>
          <div class="field">
            <label for="inv-color">Color</label>
            <select id="inv-color"><option value="">Todos</option>${state.colores.map((c) => `<option value="${c.id}" ${f.color === String(c.id) ? 'selected' : ''}>${escapeHtml(c.nombre)}</option>`).join('')}</select>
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
            <input id="inv-min" type="number" min="0" value="${escapeHtml(f.min)}" placeholder="0">
          </div>
          <div class="field">
            <label for="inv-max">Precio máx. (S/)</label>
            <input id="inv-max" type="number" min="0" value="${escapeHtml(f.max)}" placeholder="500">
          </div>
        </div>
        ${hasFilters ? `<div class="filter-actions"><button type="button" class="btn btn-ghost btn-sm" id="inv-clear-filters">Limpiar filtros (${rows.length} resultados)</button></div>` : ''}
      </div>

      ${rows.length === 0 ? `
        <div class="empty-panel">
          <strong>Ninguna variante coincide con los filtros seleccionados.</strong>
          <button type="button" class="btn btn-secondary btn-sm" id="inv-clear-empty">Mostrar todo el inventario</button>
        </div>
      ` : `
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
                  <th scope="row">${escapeHtml(d.p.nombre)}<br><span class="text-muted" style="font-weight:400;font-size:0.8rem;">${escapeHtml(d.marca.nombre)} · ${escapeHtml(d.cat.nombre)}</span></th>
                  <td data-label="SKU" class="mono">${escapeHtml(d.v.sku)}</td>
                  <td data-label="Talla / Color">
                    <span style="display:inline-flex;align-items:center;gap:6px;">
                      <span class="swatch" style="background:${d.color.hex}"></span>
                      ${escapeHtml(d.talla.nombre)} · ${escapeHtml(d.color.nombre)}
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
                      <div style="display:flex;gap:6px;flex-wrap:nowrap;">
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
      `}
    `;
  }

  // 3. Movimientos / Kardex
  function renderKardexView() {
    const kf = state.kdxFilters;
    const rows = state.kardex.filter((k) => {
      const det = variantDetails(byId(state.variantes, k.variante_id));
      if (kf.local && String(k.local_id) !== kf.local) return false;
      if (kf.tipo && k.tipo_ajuste !== kf.tipo) return false;
      if (kf.q && !(`${det.p.nombre} ${det.v.sku} ${k.motivo} ${k.usuario}`.toLowerCase().includes(kf.q.toLowerCase()))) return false;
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
        <div class="filter-bar filter-bar-inv">
          <div class="field">
            <label for="kdx-filter-q">Buscar por SKU, prenda o motivo</label>
            <input id="kdx-filter-q" type="search" value="${escapeHtml(kf.q)}" placeholder="Ej. PAN-CHI02, guía interna…">
          </div>
          <div class="field">
            <label for="kdx-filter-local">Filtrar por Local</label>
            <select id="kdx-filter-local"><option value="">Todos los locales</option>${state.locales.map((l) => `<option value="${l.id}" ${kf.local === String(l.id) ? 'selected' : ''}>${escapeHtml(l.short)}</option>`).join('')}</select>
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
            ${rows.length === 0 ? '<tr><td colspan="9" class="text-muted">No hay movimientos de Kardex que coincidan con el filtro.</td></tr>' : rows.map((k) => {
              const det = variantDetails(byId(state.variantes, k.variante_id));
              const loc = byId(state.locales, k.local_id);
              const sign = k.cantidad > 0 ? `+${k.cantidad}` : `${k.cantidad}`;
              return `
                <tr>
                  <th scope="row" class="mono">${escapeHtml(k.fecha)}</th>
                  <td data-label="Prenda">${escapeHtml(det.p.nombre)} <span class="mono text-muted">(${escapeHtml(det.v.sku)})</span></td>
                  <td data-label="Local">${escapeHtml(loc.short)}</td>
                  <td data-label="Tipo"><span class="badge ${k.cantidad >= 0 ? 'badge-ok' : 'badge-warn'}">${escapeHtml(k.tipo_ajuste)}</span></td>
                  <td data-label="Anterior" class="num-col">${k.stock_anterior}</td>
                  <td data-label="Variación" class="num-col"><strong>${sign}</strong></td>
                  <td data-label="Resultante" class="num-col">${k.stock_resultante}</td>
                  <td data-label="Motivo">${escapeHtml(k.motivo)}</td>
                  <td data-label="Usuario" class="mono">${escapeHtml(k.usuario)}</td>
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
      if (state.posCat && String(d.p.categoria_id) !== state.posCat) return false;
      if (!query) return true;
      return `${d.v.sku} ${d.p.nombre} ${d.color.nombre} ${d.talla.nombre}`.toLowerCase().includes(query);
    });

    const subtotal = state.cart.reduce((s, c) => s + c.precio * c.qty, 0);
    const desc = Math.min(subtotal, Math.max(0, Number(state.posDiscount) || 0));
    const total = Math.max(0, subtotal - desc);

    return `
      <div class="page-header">
        <div>
          <h1>Mostrador POS — ${escapeHtml(local.short)}</h1>
          <p class="text-muted">Registro ágil de salida por venta en tienda con cálculo en servidor y cobro declarativo (sin pasarela online).</p>
        </div>
      </div>

      <div class="pos-grid">
        <section class="card" aria-labelledby="pos-catalog-h">
          <div class="field">
            <div class="field-label-row">
              <label for="pos-search" id="pos-catalog-h">Buscar prenda por SKU, nombre o talla</label>
              <span class="text-muted" style="font-size:0.78rem;">Atajo rápido: <kbd>/</kbd></span>
            </div>
            <input id="pos-search" type="search" value="${escapeHtml(state.posQuery)}" placeholder="Escanea o escribe SKU (ej. CAM-OXF01-BCO-M)…">
          </div>
          <div class="chip-bar" role="group" aria-label="Filtrar prendas del mostrador por categoría">
            <button type="button" class="chip-btn" data-pos-cat="" aria-pressed="${state.posCat === ''}">Todas</button>
            ${state.categorias.map((c) => `
              <button type="button" class="chip-btn" data-pos-cat="${c.id}" aria-pressed="${state.posCat === String(c.id)}">${escapeHtml(c.nombre)}</button>
            `).join('')}
          </div>
          <div class="pos-catalog-grid">
            ${items.map((d) => {
              const avail = d.v.stock[state.activeLocalId] || 0;
              const inCart = state.cart.find((c) => c.variante_id === d.v.id)?.qty || 0;
              const remaining = avail - inCart;
              return `
                <button type="button" class="pos-item-card ${inCart > 0 ? 'is-in-cart' : ''}" data-add-cart="${d.v.id}" ${remaining <= 0 ? 'disabled' : ''}>
                  <div class="pos-item-top">
                    <span class="mono" style="font-size:0.75rem;color:var(--ink-secondary);">${escapeHtml(d.v.sku)}</span>
                    <div style="display:flex;gap:4px;align-items:center;">
                      ${inCart > 0 ? `<span class="badge badge-brand tabular">×${inCart}</span>` : ''}
                      <span class="badge ${remaining > 0 ? 'badge-ok' : 'badge-danger'}">${remaining} disp.</span>
                    </div>
                  </div>
                  <strong style="font-size:0.94rem;">${escapeHtml(d.p.nombre)}</strong>
                  <div style="display:flex;align-items:center;gap:6px;font-size:0.82rem;color:var(--ink-secondary);">
                    <span class="swatch" style="background:${d.color.hex}"></span>
                    <span>Talla ${escapeHtml(d.talla.nombre)} · ${escapeHtml(d.color.nombre)}</span>
                  </div>
                  <strong class="mono" style="margin-top:auto;color:var(--brand-primary);font-size:1.05rem;">${money(d.p.precio_venta)}</strong>
                </button>
              `;
            }).join('')}
          </div>
        </section>

        <aside class="pos-ticket-card" aria-labelledby="pos-ticket-h">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
            <h2 id="pos-ticket-h">Detalle de Venta</h2>
            <div style="display:flex;align-items:center;gap:6px;">
              ${state.cart.length > 0 ? '<button type="button" class="btn btn-ghost btn-sm" id="pos-clear-cart">Vaciar</button>' : ''}
              <span class="badge badge-neutral">${escapeHtml(user.username)}</span>
            </div>
          </div>
          <div class="cart-list">
            ${state.cart.length === 0 ? '<p class="text-muted">Selecciona prendas del listado para iniciar una venta.</p>' : state.cart.map((c) => {
              const det = variantDetails(byId(state.variantes, c.variante_id));
              return `
                <div class="cart-row">
                  <div>
                    <strong style="font-size:0.88rem;">${escapeHtml(det.p.nombre)}</strong>
                    <div class="text-muted mono" style="font-size:0.76rem;">${escapeHtml(det.talla.nombre)} · ${money(c.precio)} c/u</div>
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
    const sf = state.salesFilters;
    const rows = state.ventas.filter((v) => {
      if (!isAdmin && v.local_id !== user.local_id) return false;
      if (isAdmin && sf.local && String(v.local_id) !== sf.local) return false;
      if (sf.estado && v.estado !== sf.estado) return false;
      if (sf.q && !v.numero_ticket.toLowerCase().includes(sf.q.toLowerCase())) return false;
      return true;
    });

    return `
      <div class="page-header">
        <div>
          <h1>Historial de Ventas Internas</h1>
          <p class="text-muted">${isAdmin ? 'Consolidado de tickets de ambos locales con opción de anulación supervisada.' : `Tickets emitidos en ${escapeHtml(byId(state.locales, user.local_id).short)}.`}</p>
        </div>
      </div>

      <div class="card">
        <div class="filter-bar filter-bar-inv">
          <div class="field">
            <label for="sales-q">Buscar por N° de ticket</label>
            <input id="sales-q" type="search" value="${escapeHtml(sf.q)}" placeholder="Ej. TICK-L1-000145…">
          </div>
          ${isAdmin ? `
            <div class="field">
              <label for="sales-local">Local</label>
              <select id="sales-local"><option value="">Todos</option>${state.locales.map((l) => `<option value="${l.id}" ${sf.local === String(l.id) ? 'selected' : ''}>${escapeHtml(l.short)}</option>`).join('')}</select>
            </div>
          ` : ''}
          <div class="field">
            <label for="sales-estado">Estado</label>
            <select id="sales-estado">
              <option value="">Todos</option>
              <option value="COMPLETADA" ${sf.estado === 'COMPLETADA' ? 'selected' : ''}>COMPLETADA</option>
              <option value="ANULADA" ${sf.estado === 'ANULADA' ? 'selected' : ''}>ANULADA</option>
            </select>
          </div>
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
            ${rows.length === 0 ? '<tr><td colspan="8" class="text-muted">No hay ventas que coincidan con el filtro.</td></tr>' : rows.map((s) => {
              const loc = byId(state.locales, s.local_id);
              const usr = byId(state.usuarios, s.usuario_id);
              const payTxt = s.pagos.map((p) => `${byId(state.metodosPago, p.metodo_pago_id).nombre}: ${money(p.monto)}`).join(' + ');
              return `
                <tr>
                  <th scope="row" class="mono">${escapeHtml(s.numero_ticket)}</th>
                  <td data-label="Fecha" class="mono">${escapeHtml(s.fecha_venta)}</td>
                  <td data-label="Local">${escapeHtml(loc.short)}</td>
                  <td data-label="Vendedor">${usr ? escapeHtml(usr.username) : '—'}</td>
                  <td data-label="Medios">${escapeHtml(payTxt)}</td>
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
                      <td data-label="Nombre"><strong>${escapeHtml(item.nombre)}</strong></td>
                      ${active === 'colores' ? `<td data-label="HEX"><span style="display:inline-flex;align-items:center;gap:8px;" class="mono"><span class="swatch" style="background:${item.hex}"></span>${escapeHtml(item.hex)}</span></td>` : ''}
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

  // Calculador compartido para Reportes y Vista Previa
  function computeReportStats() {
    const rf = state.repFilters;
    const validSales = state.ventas.filter((v) => {
      if (v.estado !== 'COMPLETADA') return false;
      if (rf.local && String(v.local_id) !== rf.local) return false;
      return true;
    });

    let revL1 = 0;
    let revL2 = 0;
    let totalRevenue = 0;
    let totalCost = 0;
    let totalUnits = 0;
    const countsByVar = {};

    validSales.forEach((v) => {
      let saleFilteredSubtotal = 0;
      v.items.forEach((it) => {
        const det = variantDetails(byId(state.variantes, it.variante_id));
        if (rf.cat && String(det.p.categoria_id) !== rf.cat) return;
        saleFilteredSubtotal += it.subtotal;
        totalCost += (it.costo_unitario || 0) * it.cantidad;
        totalUnits += it.cantidad;
        countsByVar[it.variante_id] = (countsByVar[it.variante_id] || 0) + it.cantidad;
      });
      const ratio = v.subtotal > 0 ? saleFilteredSubtotal / v.subtotal : 0;
      const netSale = Number((v.total * ratio).toFixed(2));
      totalRevenue += netSale;
      if (v.local_id === 1) revL1 += netSale;
      if (v.local_id === 2) revL2 += netSale;
    });

    const totalShare = Math.max(revL1 + revL2, 0.01);
    const l1Pct = totalRevenue > 0 ? Math.round((revL1 / totalShare) * 100) : 0;
    const l2Pct = totalRevenue > 0 ? 100 - l1Pct : 0;
    const margin = totalRevenue - totalCost;
    const ranking = Object.entries(countsByVar)
      .map(([vid, qty]) => ({ det: variantDetails(byId(state.variantes, vid)), qty }))
      .sort((a, b) => b.qty - a.qty);

    return { validSalesCount: validSales.length, revL1, revL2, l1Pct, l2Pct, totalRevenue, margin, totalUnits, ranking };
  }

  // 7. Reportes e Ingresos
  function renderReportesView() {
    const rf = state.repFilters;
    const st = computeReportStats();

    return `
      <div class="page-header">
        <div>
          <h1>Reportes e Ingresos Netos</h1>
          <p class="text-muted">Cálculo automático excluyendo tickets anulados (<code>estado = 'COMPLETADA'</code>).</p>
        </div>
        <div class="page-header-actions">
          <button type="button" class="btn btn-primary" id="rep-preview-btn">Vista Previa de Reporte Ejecutivo</button>
        </div>
      </div>

      <div class="card">
        <div class="filter-bar filter-bar-inv">
          <div class="field">
            <label for="rep-local">Filtrar por Local</label>
            <select id="rep-local"><option value="">Ambos locales (Consolidado)</option>${state.locales.map((l) => `<option value="${l.id}" ${rf.local === String(l.id) ? 'selected' : ''}>${escapeHtml(l.short)}</option>`).join('')}</select>
          </div>
          <div class="field">
            <label for="rep-cat">Filtrar por Categoría</label>
            <select id="rep-cat"><option value="">Todas las categorías</option>${state.categorias.map((c) => `<option value="${c.id}" ${rf.cat === String(c.id) ? 'selected' : ''}>${escapeHtml(c.nombre)}</option>`).join('')}</select>
          </div>
        </div>
      </div>

      <section class="kpi-grid" aria-label="Totales del reporte filtrado">
        <div class="kpi-card">
          <div class="kpi-head"><span class="kpi-dot" aria-hidden="true"></span><span class="kpi-label">Ingresos Netos</span></div>
          <strong class="kpi-value mono">${money(st.totalRevenue)}</strong>
          <span class="kpi-sub">${st.validSalesCount} tickets completados</span>
        </div>
        <div class="kpi-card kpi-ok">
          <div class="kpi-head"><span class="kpi-dot" aria-hidden="true"></span><span class="kpi-label">Margen Bruto Estimado</span></div>
          <strong class="kpi-value mono">${money(st.margin)}</strong>
          <span class="kpi-sub">Uso exclusivo de Administrador</span>
        </div>
        <div class="kpi-card kpi-bronze">
          <div class="kpi-head"><span class="kpi-dot" aria-hidden="true"></span><span class="kpi-label">Unidades Vendidas</span></div>
          <strong class="kpi-value">${st.totalUnits} u.</strong>
          <span class="kpi-sub">Despacho efectivo en mostrador</span>
        </div>
      </section>

      <div class="split-2">
        <section class="card">
          <h2>Comparativo entre Locales (Ingresos Netos)</h2>
          <div class="stacked-bar" role="img" aria-label="Local 1 aporta ${st.l1Pct}% y Local 2 aporta ${st.l2Pct}%">
            <div class="stacked-seg-l1" style="width:${st.l1Pct}%"></div>
            <div class="stacked-seg-l2" style="width:${st.l2Pct}%"></div>
          </div>
          <div class="stacked-legend">
            <span class="legend-entry"><span class="swatch" style="background:var(--brand-primary)"></span><span><strong>Local 1:</strong> <span class="mono">${money(st.revL1)} (${st.l1Pct} %)</span></span></span>
            <span class="legend-entry"><span class="swatch" style="background:var(--brand-bronze)"></span><span><strong>Local 2:</strong> <span class="mono">${money(st.revL2)} (${st.l2Pct} %)</span></span></span>
          </div>
          <hr style="border:0;border-top:1px solid var(--border-subtle);margin:16px 0;">
          <h2 style="margin-bottom:6px;">Presets de Filtros Guardados (RF-62)</h2>
          <div class="divided-list">
            ${state.presets.map((pr) => `
              <button type="button" class="preset-row-btn" data-apply-preset="${pr.id}" aria-pressed="${state.selectedPresetId === pr.id}">
                <span>${escapeHtml(pr.nombre_reporte)}</span>
                <span class="badge badge-neutral">${escapeHtml(pr.filtros_json.etiqueta)}</span>
              </button>
            `).join('')}
          </div>
        </section>

        <section class="card">
          <h2>Ranking de Prendas Vendidas</h2>
          <div class="divided-list" style="margin-top:8px;">
            ${st.ranking.length === 0 ? '<p class="text-muted">Sin ventas completadas para el filtro actual.</p>' : st.ranking.map((r, idx) => `
              <div class="divided-row">
                <div class="divided-row-main">
                  <strong>#${idx + 1} ${escapeHtml(r.det.p.nombre)}</strong>
                  <div class="text-muted mono" style="font-size:0.78rem;">${escapeHtml(r.det.v.sku)}</div>
                </div>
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
    const af = state.audFilters;
    const actions = Array.from(new Set(state.auditoria.map((a) => a.accion)));
    const rows = state.auditoria.filter((a) => {
      if (af.accion && a.accion !== af.accion) return false;
      if (af.q && !(`${a.usuario} ${a.accion} ${a.entidad} ${a.detalle}`.toLowerCase().includes(af.q.toLowerCase()))) return false;
      return true;
    });

    return `
      <div class="page-header">
        <div>
          <h1>Bitácora Inmutable de Auditoría (INSERT ONLY)</h1>
          <p class="text-muted">Registro cronológico de operaciones críticas sin botones de modificación ni eliminación (RNF-04).</p>
        </div>
      </div>

      <div class="card">
        <div class="filter-bar filter-bar-inv">
          <div class="field">
            <label for="aud-q">Buscar por usuario, entidad o detalle</label>
            <input id="aud-q" type="search" value="${escapeHtml(af.q)}" placeholder="Ej. admin, TICK-L1, Kardex…">
          </div>
          <div class="field">
            <label for="aud-accion">Tipo de Acción</label>
            <select id="aud-accion">
              <option value="">Todas las acciones</option>
              ${actions.map((act) => `<option value="${escapeHtml(act)}" ${af.accion === act ? 'selected' : ''}>${escapeHtml(act)}</option>`).join('')}
            </select>
          </div>
        </div>
      </div>

      <div tabindex="0" role="region" aria-labelledby="aud-table-cap" class="table-wrapper">
        <table class="data-table">
          <caption id="aud-table-cap">Eventos auditados (${rows.length})</caption>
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
            ${rows.length === 0 ? '<tr><td colspan="6" class="text-muted">No hay registros de auditoría para el filtro aplicado.</td></tr>' : rows.map((a) => `
              <tr>
                <th scope="row" class="mono">${escapeHtml(a.fecha)}</th>
                <td data-label="Usuario" class="mono">${escapeHtml(a.usuario)}</td>
                <td data-label="Acción"><span class="badge ${a.accion.includes('FAILED') || a.accion.includes('ANULAR') || a.accion.includes('BLOCKED') ? 'badge-danger' : 'badge-neutral'}">${escapeHtml(a.accion)}</span></td>
                <td data-label="Entidad" class="mono">${escapeHtml(a.entidad)} #${a.entidad_id}</td>
                <td data-label="Detalle">${escapeHtml(a.detalle)}</td>
                <td data-label="IP" class="mono">${escapeHtml(a.ip)}</td>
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
          <p class="text-muted">Control de cuentas, asignaciones de tienda, reseteo de clave y desbloqueo tras 3 intentos fallidos (RF-06, RF-10..14, RF-73).</p>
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
              const label = u.bloqueado ? 'Bloqueado' : (u.activo ? 'Activo' : 'Inactivo');
              return `
                <tr>
                  <th scope="row">${escapeHtml(u.nombre_completo)}</th>
                  <td data-label="Usuario" class="mono">${escapeHtml(u.username)}</td>
                  <td data-label="DNI" class="mono">${escapeHtml(u.documento_identidad)}</td>
                  <td data-label="Rol"><span class="badge badge-brand">${escapeHtml(u.rol)}</span></td>
                  <td data-label="Local">${escapeHtml(loc)}</td>
                  <td data-label="Estado"><span class="badge ${u.bloqueado || !u.activo ? 'badge-danger' : 'badge-ok'}">${label}</span></td>
                  <td data-label="Acciones">
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                      ${u.bloqueado ? `<button type="button" class="btn btn-secondary btn-sm" data-unlock-user="${u.id}">Desbloquear</button>` : ''}
                      <button type="button" class="btn btn-secondary btn-sm" data-reset-pwd="${u.id}">Resetear Clave</button>
                      ${u.id !== state.currentUserId ? `<button type="button" class="btn btn-ghost btn-sm" data-toggle-user="${u.id}">${u.activo ? 'Desactivar' : 'Reactivar'}</button>` : '<span class="text-muted" style="font-size:0.8rem;align-self:center;">Sesión actual</span>'}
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

  // 10. Catálogo Digital Público (Sin login, sin precio_compra, sin pasarela de pago ni salidas externas)
  function renderPublicCatalogView() {
    const pf = state.pubFilters;
    const user = currentUser();
    const hasPubFilters = Boolean(pf.q || pf.cat || pf.talla || pf.color);
    const cards = state.productos.filter((p) => p.activo).map((p) => {
      const vars = state.variantes.filter((v) => v.producto_id === p.id).map(variantDetails);
      const cat = byId(state.categorias, p.categoria_id);
      const marca = byId(state.marcas, p.marca_id);
      const l1 = vars.reduce((s, d) => s + d.l1, 0);
      const l2 = vars.reduce((s, d) => s + d.l2, 0);
      const selectedColorId = state.publicCardColors[p.id] || vars[0]?.color.id;
      const activeVar = vars.find((v) => v.color.id === selectedColorId) || vars[0];
      const uniqueColors = [];
      vars.forEach((v) => {
        if (!uniqueColors.some((c) => c.id === v.color.id)) uniqueColors.push(v.color);
      });
      const uniqueSizes = Array.from(new Set(vars.map((v) => v.talla.nombre)));
      return { p, vars, cat, marca, l1, l2, activeVar, uniqueColors, uniqueSizes };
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
          <span class="brand-mark"><span class="brand-crest" aria-hidden="true">M</span> Machi's</span>
          <span class="brand-sub">Indumentaria Masculina — Tacna, Perú</span>
        </div>
        <nav aria-label="Navegación pública" class="public-nav">
          <button type="button" class="btn btn-ghost btn-sm" id="pub-branches-btn">Sucursales en Tacna</button>
          <button type="button" class="btn btn-primary btn-sm" id="pub-staff-btn">
            ${user ? 'Volver al Panel Interno' : 'Acceso Personal'}
          </button>
        </nav>
      </header>

      <main id="main-content" class="page-content" tabindex="-1">
        <section class="public-hero">
          <div>
            <span class="public-kicker">Colección Permanente · Stock Verificado</span>
            <h1>Vitrina Digital de Indumentaria Masculina</h1>
            <p>Explora nuestras prendas vigentes, previsualiza cada tono disponible y verifica en tiempo real la existencia física en nuestras dos tiendas de Tacna.</p>
          </div>
          <div class="hero-stores-card">
            <div class="hero-store-item">
              <strong>Local 1 — Centro Histórico</strong><br>
              <span>Av. San Martín N° 450 · Tel. 052-412345</span>
            </div>
            <div class="hero-store-item">
              <strong>Local 2 — Zona Comercial</strong><br>
              <span>Av. Bolognesi N° 820 · Tel. 052-429876</span>
            </div>
          </div>
        </section>

        <section class="card" aria-label="Filtros del catálogo público">
          <div class="filter-bar">
            <div class="field">
              <label for="pub-q">Buscar prenda o estilo</label>
              <input id="pub-q" type="search" value="${escapeHtml(pf.q)}" placeholder="Ej. Camisa Oxford, Polo Pima, Jeans…">
            </div>
            <div class="field">
              <label for="pub-cat">Categoría</label>
              <select id="pub-cat"><option value="">Todas</option>${state.categorias.map((c) => `<option value="${c.id}" ${pf.cat === String(c.id) ? 'selected' : ''}>${escapeHtml(c.nombre)}</option>`).join('')}</select>
            </div>
            <div class="field">
              <label for="pub-talla">Talla</label>
              <select id="pub-talla"><option value="">Todas</option>${state.tallas.map((t) => `<option value="${t.id}" ${pf.talla === String(t.id) ? 'selected' : ''}>${escapeHtml(t.nombre)}</option>`).join('')}</select>
            </div>
            <div class="field">
              <label for="pub-color">Color</label>
              <select id="pub-color"><option value="">Todos</option>${state.colores.map((c) => `<option value="${c.id}" ${pf.color === String(c.id) ? 'selected' : ''}>${escapeHtml(c.nombre)}</option>`).join('')}</select>
            </div>
          </div>
          <div class="chip-bar" role="group" aria-label="Categorías rápidas del catálogo">
            <button type="button" class="chip-btn" data-pub-cat-pill="" aria-pressed="${pf.cat === ''}">Toda la colección</button>
            ${state.categorias.map((c) => `
              <button type="button" class="chip-btn" data-pub-cat-pill="${c.id}" aria-pressed="${pf.cat === String(c.id)}">${escapeHtml(c.nombre)}</button>
            `).join('')}
          </div>
          ${hasPubFilters ? `<div class="filter-actions"><button type="button" class="btn btn-ghost btn-sm" id="pub-clear-filters">Limpiar filtros (${cards.length} prendas)</button></div>` : ''}
        </section>

        ${cards.length === 0 ? `
          <div class="empty-panel">
            <strong>No encontramos prendas con esa combinación de filtros.</strong>
            <button type="button" class="btn btn-secondary btn-sm" id="pub-clear-empty">Ver toda la colección</button>
          </div>
        ` : `
          <section class="catalog-grid" aria-label="Prendas disponibles">
            ${cards.map((c) => `
              <article class="product-card">
                <div class="garment-visual">
                  ${garmentSvg(c.cat.silueta, c.activeVar ? c.activeVar.color.hex : '#0F3D5E')}
                  <span class="badge ${c.l1 + c.l2 > 0 ? 'badge-ok' : 'badge-danger'}" style="position:absolute;top:10px;right:10px;">
                    ${c.l1 + c.l2 > 0 ? 'Disponible' : 'Temporalmente Agotado'}
                  </span>
                </div>
                <div class="product-card-body">
                  <div class="variant-meta-strip">
                    <span class="text-muted" style="font-size:0.78rem;">${escapeHtml(c.marca.nombre)} · ${escapeHtml(c.cat.nombre)}</span>
                    <div style="display:flex;gap:4px;" aria-label="Colores disponibles">
                      ${c.uniqueColors.map((col) => `
                        <button type="button" class="swatch-btn" data-card-prod="${c.p.id}" data-card-color="${col.id}" aria-pressed="${c.activeVar?.color.id === col.id}" title="Ver en ${escapeHtml(col.nombre)}" aria-label="Previsualizar ${escapeHtml(c.p.nombre)} en ${escapeHtml(col.nombre)}">
                          <span style="background:${col.hex}"></span>
                        </button>
                      `).join('')}
                    </div>
                  </div>
                  <h2>${escapeHtml(c.p.nombre)}</h2>
                  <div class="variant-meta-strip">
                    <p class="price-tag">${money(c.p.precio_venta)}</p>
                    <div class="size-pills" aria-label="Tallas disponibles">
                      ${c.uniqueSizes.map((sz) => `<span class="size-pill">${escapeHtml(sz)}</span>`).join('')}
                    </div>
                  </div>
                  <div style="display:flex;gap:6px;flex-wrap:wrap;font-size:0.78rem;">
                    <span class="badge ${c.l1 > 0 ? 'badge-neutral' : 'badge-danger'}">San Martín: ${c.l1 > 0 ? `${c.l1} u.` : 'Agotado'}</span>
                    <span class="badge ${c.l2 > 0 ? 'badge-neutral' : 'badge-danger'}">Bolognesi: ${c.l2 > 0 ? `${c.l2} u.` : 'Agotado'}</span>
                  </div>
                  <button type="button" class="btn btn-secondary btn-sm" style="margin-top:auto;" data-public-detail="${c.p.id}">Ver tallas y disponibilidad</button>
                </div>
              </article>
            `).join('')}
          </section>
        `}
      </main>

      <footer id="public-branches" class="public-footer">
        <div class="public-footer-inner">
          <div>
            <span class="brand-mark"><span class="brand-crest" aria-hidden="true">M</span> Machi's</span>
            <p class="text-muted" style="margin-top:8px;">Catálogo informativo oficial de stock físico en Tacna. Atención presencial y reserva directa en mostrador.</p>
          </div>
          ${state.locales.map((loc) => `
            <div>
              <strong>${escapeHtml(loc.short)}</strong>
              <p class="text-muted" style="margin-top:4px;">${escapeHtml(loc.direccion)}</p>
              <p class="text-muted">${escapeHtml(loc.horario)}</p>
              <p class="text-muted mono" style="font-size:0.82rem;">Tel. ${escapeHtml(loc.telefono)}</p>
            </div>
          `).join('')}
          <div style="display:flex;flex-direction:column;gap:8px;align-items:flex-start;">
            <strong>Personal de Tienda</strong>
            <button type="button" class="btn btn-secondary btn-sm" id="pub-footer-login">
              ${user ? 'Ir al Panel de Gestión' : 'Iniciar Sesión de Personal'}
            </button>
          </div>
        </div>
      </footer>
    `;
  }

  // 11. Login View
  function renderLoginView() {
    return `
      <main id="main-content" class="login-shell">
        <section class="login-editorial" aria-label="Identidad del sistema">
          <div>
            <span class="brand-mark" style="color:#FFFFFF;"><span class="brand-crest" aria-hidden="true">M</span> Machi's</span>
            <h2 style="margin-top:26px;">SYSELL Web v2.0 — Control Integral de Tiendas</h2>
            <p>Plataforma interna de gestión para indumentaria masculina en Tacna, sincronizando existencias y operaciones en dos sucursales.</p>
            <div class="login-pillars">
              <div class="login-pillar"><strong>Inventario Multilocal &amp; Kardex:</strong> Trazabilidad auditada de ingresos, mermas y traslados entre San Martín y Bolognesi.</div>
              <div class="login-pillar"><strong>Mostrador POS Ágil:</strong> Registro de salidas en menos de 1 minuto con medios de pago declarativos y ticket interno RF-76.</div>
              <div class="login-pillar"><strong>Seguridad RBAC (RF-06):</strong> Protección activa de sesión y bloqueo automático al tercer intento fallido consecutivo.</div>
            </div>
          </div>
          <div style="font-size:0.82rem;color:#C2D2E0;">
            Machi's Indumentaria Masculina · Tacna, Perú
          </div>
        </section>

        <section class="login-form-pane">
          <div class="login-card" aria-labelledby="login-title">
            <div>
              <h1 id="login-title">Acceso al Sistema</h1>
              <p class="text-muted">Ingresa tus credenciales asignadas por administración.</p>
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

            <details class="login-help-details">
              <summary>¿Cuentas de demostración del prototipo?</summary>
              <div class="login-help-body">
                <div>Administrador: <code class="mono">admin</code> / <code class="mono">Admin1234!</code></div>
                <div>Vendedor Local 1: <code class="mono">vendedor1</code> / <code class="mono">Vendedor1234!</code></div>
                <div>Vendedor Local 2: <code class="mono">vendedor2</code> / <code class="mono">Vendedor1234!</code></div>
              </div>
            </details>

            <button type="button" class="btn btn-ghost btn-sm" id="login-to-public">← Volver al Catálogo Digital Público</button>
          </div>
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
    bindLiveInput('inv-q', (v) => { state.invFilters.q = v; });
    bindLiveInput('inv-min', (v) => { state.invFilters.min = v; });
    bindLiveInput('inv-max', (v) => { state.invFilters.max = v; });
    ['inv-cat', 'inv-marca', 'inv-talla', 'inv-color', 'inv-estado'].forEach((id) => {
      const map = { 'inv-cat': 'cat', 'inv-marca': 'marca', 'inv-talla': 'talla', 'inv-color': 'color', 'inv-estado': 'estado' };
      $(id)?.addEventListener('change', (e) => { state.invFilters[map[id]] = e.target.value; render(); });
    });
    const clearInvFilters = () => {
      state.invFilters = { q: '', cat: '', marca: '', talla: '', color: '', estado: '', min: '', max: '' };
      render();
    };
    $('inv-clear-filters')?.addEventListener('click', clearInvFilters);
    $('inv-clear-empty')?.addEventListener('click', clearInvFilters);
    $('inv-new-product')?.addEventListener('click', () => openProductModal(null));
    $('inv-open-kardex')?.addEventListener('click', () => openKardexModal());
    document.querySelectorAll('[data-edit-prod]').forEach((b) => b.addEventListener('click', () => openProductModal(Number(b.dataset.editProd))));
    document.querySelectorAll('[data-adjust-var]').forEach((b) => b.addEventListener('click', () => openKardexModal({ variante_id: b.dataset.adjustVar })));

    // Kardex filters & button
    bindLiveInput('kdx-filter-q', (v) => { state.kdxFilters.q = v; });
    $('kdx-filter-local')?.addEventListener('change', (e) => { state.kdxFilters.local = e.target.value; render(); });
    $('kdx-filter-tipo')?.addEventListener('change', (e) => { state.kdxFilters.tipo = e.target.value; render(); });
    $('kdx-new-btn')?.addEventListener('click', () => openKardexModal());

    // POS
    bindLiveInput('pos-search', (v) => { state.posQuery = v; });
    bindLiveInput('pos-discount', (v) => { state.posDiscount = Number(v) || 0; });
    $('pos-clear-cart')?.addEventListener('click', () => {
      state.cart = [];
      state.posDiscount = 0;
      announce('Carrito del mostrador vaciado');
      render();
    });
    document.querySelectorAll('[data-pos-cat]').forEach((b) => {
      b.addEventListener('click', () => { state.posCat = b.dataset.posCat; render(); });
    });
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
    bindLiveInput('sales-q', (v) => { state.salesFilters.q = v; });
    $('sales-local')?.addEventListener('change', (e) => { state.salesFilters.local = e.target.value; render(); });
    $('sales-estado')?.addEventListener('change', (e) => { state.salesFilters.estado = e.target.value; render(); });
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
    $('rep-local')?.addEventListener('change', (e) => { state.repFilters.local = e.target.value; state.selectedPresetId = null; render(); });
    $('rep-cat')?.addEventListener('change', (e) => { state.repFilters.cat = e.target.value; state.selectedPresetId = null; render(); });
    document.querySelectorAll('[data-apply-preset]').forEach((b) => {
      b.addEventListener('click', () => {
        const pr = byId(state.presets, b.dataset.applyPreset);
        if (!pr) return;
        state.selectedPresetId = pr.id;
        state.repFilters.local = pr.filtros_json.local || '';
        state.repFilters.cat = pr.filtros_json.cat || '';
        announce(`Preset "${pr.nombre_reporte}" aplicado`);
        render();
      });
    });
    $('rep-preview-btn')?.addEventListener('click', openReportPreviewModal);

    // Auditoría
    bindLiveInput('aud-q', (v) => { state.audFilters.q = v; });
    $('aud-accion')?.addEventListener('change', (e) => { state.audFilters.accion = e.target.value; render(); });

    // Usuarios
    $('usr-new-btn')?.addEventListener('click', () => {
      $('usr-local').innerHTML = `<option value="">Global (Administrador)</option>${state.locales.map((l) => `<option value="${l.id}">${escapeHtml(l.short)}</option>`).join('')}`;
      $('user-form-error').hidden = true;
      $('user-dialog').showModal();
    });
    document.querySelectorAll('[data-reset-pwd]').forEach((b) => {
      b.addEventListener('click', () => openResetPwdModal(Number(b.dataset.resetPwd)));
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
    const goStaff = () => navigate(currentUser() ? 'dashboard' : 'login');
    $('pub-staff-btn')?.addEventListener('click', goStaff);
    $('pub-footer-login')?.addEventListener('click', goStaff);
    $('pub-branches-btn')?.addEventListener('click', () => {
      $('public-branches')?.scrollIntoView({ behavior: 'smooth' });
    });
    bindLiveInput('pub-q', (v) => { state.pubFilters.q = v; });
    ['pub-cat', 'pub-talla', 'pub-color'].forEach((id) => {
      const key = { 'pub-cat': 'cat', 'pub-talla': 'talla', 'pub-color': 'color' }[id];
      $(id)?.addEventListener('change', (e) => { state.pubFilters[key] = e.target.value; render(); });
    });
    document.querySelectorAll('[data-pub-cat-pill]').forEach((b) => {
      b.addEventListener('click', () => { state.pubFilters.cat = b.dataset.pubCatPill; render(); });
    });
    const clearPub = () => {
      state.pubFilters = { q: '', cat: '', talla: '', color: '' };
      render();
    };
    $('pub-clear-filters')?.addEventListener('click', clearPub);
    $('pub-clear-empty')?.addEventListener('click', clearPub);
    document.querySelectorAll('[data-card-prod]').forEach((b) => {
      b.addEventListener('click', () => {
        state.publicCardColors[Number(b.dataset.cardProd)] = Number(b.dataset.cardColor);
        render();
      });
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
    $('prod-categoria').innerHTML = state.categorias.map((c) => `<option value="${c.id}">${escapeHtml(c.nombre)}</option>`).join('');
    $('prod-marca').innerHTML = state.marcas.map((m) => `<option value="${m.id}">${escapeHtml(m.nombre)}</option>`).join('');
    $('prod-talla').innerHTML = state.tallas.map((t) => `<option value="${t.id}">${escapeHtml(t.nombre)}</option>`).join('');
    $('prod-color').innerHTML = state.colores.map((c) => `<option value="${c.id}">${escapeHtml(c.nombre)}</option>`).join('');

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
      return `<option value="${v.id}">${escapeHtml(d.p.nombre)} — ${escapeHtml(d.talla.nombre)} ${escapeHtml(d.color.nombre)} (${escapeHtml(d.v.sku)}) [L1:${d.l1} | L2:${d.l2}]</option>`;
    }).join('');
    $('kdx-local').innerHTML = state.locales.map((l) => `<option value="${l.id}">${escapeHtml(l.short)}</option>`).join('');
    $('kdx-local-destino').innerHTML = state.locales.map((l) => `<option value="${l.id}">${escapeHtml(l.short)}</option>`).join('');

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
            ${state.metodosPago.map((m) => `<option value="${m.id}" ${m.id === p.metodo_pago_id ? 'selected' : ''}>${escapeHtml(m.nombre)}</option>`).join('')}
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
            : `<input id="pm-extra-${idx}" type="text" value="${escapeHtml(p.referencia || '')}" placeholder="Ej. 482910" data-pm-idx="${idx}" data-pm-field="referencia">`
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

  function updateCheckoutTotals() {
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
          <span>${escapeHtml(loc.nombre)}</span><br>
          <span>Ticket Interno: <strong>${escapeHtml(s.numero_ticket)}</strong></span><br>
          <span>${escapeHtml(s.fecha_venta)} · Estado: ${escapeHtml(s.estado)}</span>
        </div>
        <div class="receipt-divider"></div>
        ${s.items.map((it) => {
          const det = variantDetails(byId(state.variantes, it.variante_id));
          return `<div style="display:flex;justify-content:space-between;gap:8px;"><span>${it.cantidad}x ${escapeHtml(det.p.nombre)} (${escapeHtml(det.talla.nombre)})</span><span>${money(it.subtotal)}</span></div>`;
        }).join('')}
        <div class="receipt-divider"></div>
        <div style="display:flex;justify-content:space-between;"><span>Subtotal:</span><span>${money(s.subtotal)}</span></div>
        <div style="display:flex;justify-content:space-between;"><span>Descuento:</span><span>- ${money(s.descuento)}</span></div>
        <div style="display:flex;justify-content:space-between;font-weight:700;"><span>TOTAL:</span><span>${money(s.total)}</span></div>
        <div class="receipt-divider"></div>
        <div><strong>Pagos declarados:</strong> ${s.pagos.map((p) => `${escapeHtml(byId(state.metodosPago, p.metodo_pago_id).nombre)} ${money(p.monto)}${p.vuelto > 0 ? ` (Vuelto ${money(p.vuelto)})` : ''}`).join(' | ')}</div>
        ${s.motivo_anulacion ? `<div style="color:#991B1B;"><strong>Motivo anulación:</strong> ${escapeHtml(s.motivo_anulacion)}</div>` : ''}
        <div class="receipt-legal">Comprobante de control interno — Sin validez tributaria ante SUNAT (RF-76)</div>
      </div>
    `;
    $('ticket-dialog-footer').innerHTML = `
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

  function openResetPwdModal(userId) {
    const u = byId(state.usuarios, userId);
    $('rpwd-user-id').value = userId;
    $('rpwd-user-summary').textContent = `Cuenta seleccionada: ${u.nombre_completo} (${u.username}) — Rol ${u.rol}.`;
    $('rpwd-new').value = '';
    $('rpwd-confirm').value = '';
    $('rpwd-form-error').hidden = true;
    $('reset-pwd-dialog').showModal();
  }

  function openReportPreviewModal() {
    const rf = state.repFilters;
    const st = computeReportStats();
    const localLabel = rf.local ? byId(state.locales, rf.local).nombre : 'Ambas Sucursales (Local 1 y Local 2)';
    const catLabel = rf.cat ? byId(state.categorias, rf.cat).nombre : 'Todas las categorías';

    $('report-preview-body').innerHTML = `
      <div class="report-sheet">
        <div class="report-sheet-head">
          <div>
            <span class="badge badge-bronze">Reporte Interno de Gerencia</span>
            <h2 style="margin-top:6px;">Machi's — Indumentaria Masculina</h2>
            <p class="text-muted">Sedes: ${escapeHtml(localLabel)} · Categoría: ${escapeHtml(catLabel)}</p>
          </div>
          <div class="mono text-muted" style="font-size:0.8rem;text-align:right;">
            Emitido: ${escapeHtml(nowStamp())}<br>
            Criterio: Tickets COMPLETADA
          </div>
        </div>

        <div class="kpi-grid">
          <div class="kpi-card">
            <div class="kpi-head"><span class="kpi-dot" aria-hidden="true"></span><span class="kpi-label">Ingresos Netos</span></div>
            <strong class="kpi-value mono">${money(st.totalRevenue)}</strong>
          </div>
          <div class="kpi-card kpi-ok">
            <div class="kpi-head"><span class="kpi-dot" aria-hidden="true"></span><span class="kpi-label">Margen Bruto</span></div>
            <strong class="kpi-value mono">${money(st.margin)}</strong>
          </div>
          <div class="kpi-card kpi-bronze">
            <div class="kpi-head"><span class="kpi-dot" aria-hidden="true"></span><span class="kpi-label">Unidades</span></div>
            <strong class="kpi-value">${st.totalUnits} u.</strong>
          </div>
        </div>

        <div tabindex="0" role="region" aria-label="Resumen por tienda" class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr><th scope="col">Sucursal</th><th scope="col" class="num-col">Ingresos Netos</th></tr>
            </thead>
            <tbody>
              <tr><th scope="row">Local 1 — Av. San Martín 450</th><td data-label="Ingresos" class="num-col mono">${money(st.revL1)}</td></tr>
              <tr><th scope="row">Local 2 — Av. Bolognesi 820</th><td data-label="Ingresos" class="num-col mono">${money(st.revL2)}</td></tr>
            </tbody>
          </table>
        </div>

        <div>
          <h3 style="margin-bottom:8px;">Top Prendas Vendidas en el Periodo</h3>
          ${st.ranking.length === 0 ? '<p class="text-muted">Sin ventas completadas para mostrar.</p>' : `
            <div class="divided-list">
              ${st.ranking.map((r, i) => `
                <div class="divided-row">
                  <div class="divided-row-main"><strong>#${i + 1} ${escapeHtml(r.det.p.nombre)}</strong> <span class="mono text-muted">(${escapeHtml(r.det.v.sku)})</span></div>
                  <span class="badge badge-brand">${r.qty} u.</span>
                </div>
              `).join('')}
            </div>
          `}
        </div>
      </div>
    `;
    $('report-preview-dialog').showModal();
  }

  function openPublicDetailModal(productId, selectedColorId = null) {
    const p = byId(state.productos, productId);
    const cat = byId(state.categorias, p.categoria_id);
    const marca = byId(state.marcas, p.marca_id);
    const vars = state.variantes.filter((v) => v.producto_id === p.id).map(variantDetails);
    const activeColorId = selectedColorId || state.publicCardColors[p.id] || vars[0]?.color.id;
    const activeColor = byId(state.colores, activeColorId) || vars[0]?.color;
    const uniqueColors = [];
    vars.forEach((v) => {
      if (!uniqueColors.some((c) => c.id === v.color.id)) uniqueColors.push(v.color);
    });

    $('public-detail-title').textContent = p.nombre;
    $('public-detail-body').innerHTML = `
      <div class="form-grid-2" style="align-items:center;">
        <div class="garment-visual">${garmentSvg(cat.silueta, activeColor?.hex)}</div>
        <div style="display:flex;flex-direction:column;gap:10px;">
          <span class="text-muted">${escapeHtml(marca.nombre)} · ${escapeHtml(cat.nombre)}</span>
          <strong class="price-tag" style="font-size:1.55rem;">${money(p.precio_venta)}</strong>
          <p>${escapeHtml(p.descripcion)}</p>
          <div>
            <span class="text-muted" style="font-size:0.8rem;display:block;margin-bottom:6px;">Previsualizar color: <strong>${escapeHtml(activeColor?.nombre || 'Original')}</strong></span>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              ${uniqueColors.map((col) => `
                <button type="button" class="swatch-btn" data-detail-color="${col.id}" aria-pressed="${col.id === activeColor?.id}" title="${escapeHtml(col.nombre)}" aria-label="Seleccionar color ${escapeHtml(col.nombre)}">
                  <span style="background:${col.hex}"></span>
                </button>
              `).join('')}
            </div>
          </div>
        </div>
      </div>
      <div tabindex="0" role="region" aria-label="Stock físico por variante y tienda" class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr><th scope="col">Talla</th><th scope="col">Color</th><th scope="col" class="num-col">Local 1 (San Martín)</th><th scope="col" class="num-col">Local 2 (Bolognesi)</th></tr>
          </thead>
          <tbody>
            ${vars.map((d) => `
              <tr class="${d.color.id === activeColor?.id ? 'is-highlighted' : ''}">
                <th scope="row">${escapeHtml(d.talla.nombre)}</th>
                <td data-label="Color"><span style="display:inline-flex;align-items:center;gap:6px;"><span class="swatch" style="background:${d.color.hex}"></span>${escapeHtml(d.color.nombre)}</span></td>
                <td data-label="San Martín" class="num-col">${d.l1 > 0 ? `<span class="badge badge-ok">${d.l1} disp.</span>` : '<span class="badge badge-danger">Agotado</span>'}</td>
                <td data-label="Bolognesi" class="num-col">${d.l2 > 0 ? `<span class="badge badge-ok">${d.l2} disp.</span>` : '<span class="badge badge-danger">Agotado</span>'}</td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
      <div class="callout-info">
        <strong>Disponibilidad presencial en Tacna:</strong> Acércate a Av. San Martín N° 450 (Tel. 052-412345) o Av. Bolognesi N° 820 (Tel. 052-429876) indicando el código o talla de tu preferencia.
      </div>
    `;

    $('public-detail-body').querySelectorAll('[data-detail-color]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const cid = Number(btn.dataset.detailColor);
        state.publicCardColors[productId] = cid;
        openPublicDetailModal(productId, cid);
      });
    });

    if (!$('public-detail-dialog').open) $('public-detail-dialog').showModal();
  }

  // Persistent Dialog Form Listeners & Keyboard Shortcuts
  function bindStaticModals() {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-close-dialog]');
      if (btn) $(btn.dataset.closeDialog)?.close();
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === '/' && state.route === 'pos') {
        const tag = (document.activeElement?.tagName || '').toLowerCase();
        if (tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
          e.preventDefault();
          $('pos-search')?.focus();
        }
      }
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

    $('reset-pwd-form').addEventListener('submit', (e) => {
      e.preventDefault();
      const err = $('rpwd-form-error');
      const uid = Number($('rpwd-user-id').value);
      const p1 = $('rpwd-new').value;
      const p2 = $('rpwd-confirm').value;
      if (p1.length < 8) {
        err.textContent = 'La nueva contraseña debe tener al menos 8 caracteres.';
        err.hidden = false;
        return;
      }
      if (p1 !== p2) {
        err.textContent = 'Las contraseñas ingresadas no coinciden.';
        err.hidden = false;
        return;
      }
      const u = byId(state.usuarios, uid);
      u.pwd = p1;
      u.intentos_fallidos = 0;
      u.bloqueado = false;
      addAudit('RESET_PASSWORD', 'usuarios', u.id, `Contraseña restablecida para ${u.username} (RF-73)`);
      $('reset-pwd-dialog').close();
      announce(`Contraseña de ${u.username} actualizada`);
      render();
    });
  }

  // Hash-synced Initialization
  function initHashRouting() {
    const initialRaw = window.location.hash.replace(/^#/, '').trim();
    const initialRoute = VALID_ROUTES.includes(initialRaw) ? initialRaw : 'dashboard';
    state.route = resolveRoute(initialRoute);
    syncHash(state.route);

    window.addEventListener('hashchange', () => {
      const nextRaw = window.location.hash.replace(/^#/, '').trim();
      const nextRoute = VALID_ROUTES.includes(nextRaw) ? nextRaw : 'dashboard';
      const resolved = resolveRoute(nextRoute);
      if (resolved !== state.route) {
        state.route = resolved;
        if (window.location.hash !== `#${resolved}`) syncHash(resolved);
        render();
      }
    });
  }

  setupDialogFallbacks();
  bindStaticModals();
  initHashRouting();
  render();
})();
