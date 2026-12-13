# Matriz de Trazabilidad Integral de Requisitos

**Proyecto:** Sistema de Gestión Comercial — Tienda de Ropa para Varón (*Machi's*, SYSELL Web v2.0)  
**Versión:** 2.2 (Sincronizada 1:1 con `RNF-01..14`, `DS-01..08`, `HU-01..18`, `schema.sql` y `CP-01..77`)  
**Fecha:** Octubre 2026  
**Cobertura:** 100% de Requisitos Funcionales (`RF-01` a `RF-77`) y No Funcionales (`RNF-01` a `RNF-14`)  

---

## 📌 1. Marco Metodológico y Columnas Oficiales

La matriz garantiza trazabilidad bidireccional (hacia adelante y hacia atrás) conectando **Necesidad ➔ RF ➔ RNF ➔ Caso de Uso ➔ DFD ➔ Diseño (`DS` / Tabla real de `schema.sql`) ➔ Historia de Usuario (`HU`) ➔ Caso de Prueba (`CP`)**:

| Columna | Artefacto de Referencia |
|---|---|
| **Necesidad** | [`docs/necesidades_del_negocio.md`](necesidades_del_negocio.md) (`N-01` a `N-10`) |
| **RF** | [`docs/requisitos_funcionales.md`](requisitos_funcionales.md) (`RF-01` a `RF-77`) |
| **RNF** | [`docs/requisitos_no_funcionales.md`](requisitos_no_funcionales.md) (`RNF-01` a `RNF-14`) |
| **Caso de Uso** | [`docs/diagramas_casos_de_uso/especificaciones_casos_de_uso.md`](diagramas_casos_de_uso/especificaciones_casos_de_uso.md) (`CU-01` a `CU-15`) |
| **DFD** | [`docs/diagramas_dfd/documentacion_dfd.md`](diagramas_dfd/documentacion_dfd.md) (`P1.0` a `P5.0`, `D1` a `D5`) |
| **Diseño (DS / BD)** | [`docs/diagramas_secuencia/`](diagramas_secuencia/) (`DS-01` a `DS-08`) y [`database/schema.sql`](../database/schema.sql) (17 tablas) |
| **HU / Prueba** | [`docs/historias_de_usuario/`](historias_de_usuario/) (`HU-01` a `HU-18`) y [`docs/casos_de_prueba.md`](casos_de_prueba.md) (`CP-01` a `CP-77`) |

---

## 🔐 2. Módulo 1: Autenticación y Seguridad (15 RFs)

| Necesidad | RF | RNF | Caso de Uso | DFD | Diseño (DS / BD Real) | HU / Prueba |
|:---:|---|:---:|:---:|:---:|---|:---:|
| **N-01** | **RF-01:** Solicitar nombre de usuario | RNF-05 | CU-01 | P 1.0 | DS-01 / `usuarios.username` | HU-01 / CP-01 |
| **N-01** | **RF-02:** Solicitar contraseña | RNF-03, RNF-05 | CU-01 | P 1.0 | DS-01 / `LoginView.tsx` | HU-01 / CP-02 |
| **N-01** | **RF-03:** Autenticar usuario | RNF-02, RNF-03 | CU-01 | P 1.0 | DS-01 / `usuarios` + Sanctum | HU-01 / CP-03 |
| **N-01** | **RF-04:** Validar credenciales | RNF-03 | CU-01 | P 1.0 | DS-01 / `POST /api/v1/auth/login` | HU-01 / CP-04 |
| **N-01** | **RF-05:** Denegar acceso erróneo | RNF-07 | CU-01 | P 1.0 | DS-01 / `auditoria` (`LOGIN_FAILED`) | HU-01 / CP-05 |
| **N-01** | **RF-06:** Bloquear cuenta por 3 intentos | RNF-02, RNF-04 | CU-01 | P 1.0 | DS-01 / `usuarios` (`intentos_fallidos`, `bloqueado`) | HU-01 / CP-06 |
| **N-01** | **RF-07:** Asignar roles (Admin/Vendedor) | RNF-02 | CU-02 | P 1.0 | DS-06 / `usuarios.rol` (`ENUM`) | HU-02 / CP-07 |
| **N-01** | **RF-08:** Restringir funciones según rol | RNF-02, RNF-03 | CU-02 | P 1.0 | DS-06 / Middleware `CheckRole` | HU-02 / CP-08 |
| **N-01** | **RF-09:** Cerrar sesión de usuario | RNF-02 | CU-03 | P 1.0 | DS-01 / `POST /api/v1/auth/logout` | HU-01 / CP-09 |
| **N-02** | **RF-10:** Crear nuevo usuario | RNF-02, RNF-04 | CU-02 | P 1.0 | DS-06 / `usuarios` + `auditoria` | HU-02 / CP-10 |
| **N-02** | **RF-11:** Listar usuarios registrados | RNF-02 | CU-02 | P 1.0 | DS-06 / `usuarios`, `locales` | HU-02 / CP-11 |
| **N-02** | **RF-12:** Modificar datos de usuario | RNF-04 | CU-02 | P 1.0 | DS-06 / `usuarios` + `auditoria` | HU-02 / CP-12 |
| **N-02** | **RF-13:** Desactivar cuenta de usuario | RNF-02, RNF-04 | CU-02 | P 1.0 | DS-06 / `usuarios.activo = 0` + `auditoria` | HU-02 / CP-13 |
| **N-02** | **RF-14:** Desbloquear cuenta de usuario | RNF-02, RNF-04 | CU-02 | P 1.0 | DS-06 / `usuarios` (`bloqueado=0, intentos_fallidos=0`) | HU-02 / CP-14 |
| **N-02** | **RF-73:** Resetear contraseña por Admin | RNF-02, RNF-03 | CU-02 | P 1.0 | DS-06 / `PATCH /api/v1/usuarios/{id}/reset-password` | HU-02 / CP-73 |

---

## 📦 3. Módulo 2: Gestión de Inventario (28 RFs)

| Necesidad | RF | RNF | Caso de Uso | DFD | Diseño (DS / BD Real) | HU / Prueba |
|:---:|---|:---:|:---:|:---:|---|:---:|
| **N-04** | **RF-15:** Registrar prenda | RNF-04, RNF-12 | CU-05 | P 2.0 | DS-02 / `productos`, `imagenes_producto`, `variantes_producto` | HU-04 / CP-15 |
| **N-04** | **RF-16:** Modificar prenda | RNF-04 | CU-05 | P 2.0 | DS-02 / `productos` + `auditoria` | HU-05 / CP-16 |
| **N-04** | **RF-17:** Eliminar prenda | RNF-04 | CU-05 | P 2.0 | `productos.activo = 0` / `ON DELETE RESTRICT` | HU-04 / CP-17 |
| **N-04** | **RF-18:** Consultar prenda por SKU/nombre | RNF-11, RNF-13 | CU-04 | P 2.0 | `variantes_producto.sku` / `ft_productos_busqueda` | HU-06 / CP-18 |
| **N-04** | **RF-19:** Registrar stock inicial por local | RNF-12 | CU-05 | P 2.0 | DS-02 / `inventario` (`uk_local_variante`) | HU-04 / CP-19 |
| **N-04** | **RF-20:** Actualizar stock (ingreso/ajuste/traslado) | RNF-04, RNF-08, RNF-12 | CU-06 | P 2.0 | DS-04 / `inventario`, `ajustes_inventario` | HU-07 / CP-20 |
| **N-04** | **RF-21:** Descontar stock tras venta | RNF-08, RNF-11, RNF-12 | CU-08 | P 3.4 | DS-03 / `inventario.stock_actual` (`FOR UPDATE`) | HU-09 / CP-21 |
| **N-04** | **RF-22:** Consultar stock disponible por local | RNF-11, RNF-12 | CU-04 | P 2.0 | `inventario`, `locales` | HU-06 / CP-22 |
| **N-04** | **RF-23:** Emitir alertas de bajo stock | RNF-05 | CU-06 | P 2.0 | DS-04 / `inventario` (`stock_actual <= stock_minimo`) | HU-08 / CP-23 |
| **N-04** | **RF-24:** Configurar umbral de stock mínimo | RNF-12 | CU-06 | P 2.0 | DS-04 / `inventario.stock_minimo` | HU-08 / CP-24 |
| **N-04** | **RF-25:** Notificar stock crítico al Admin | RNF-07 | CU-06 | P 2.0 | Dashboard Alertas (`stock_actual = 0`) | HU-08 / CP-25 |
| **N-03** | **RF-26:** Registrar categoría | RNF-14 | CU-07 | P 2.0 | `categorias` (`UNIQUE nombre`) | HU-03 / CP-26 |
| **N-03** | **RF-27:** Modificar categoría | RNF-14 | CU-07 | P 2.0 | `categorias` | HU-03 / CP-27 |
| **N-03** | **RF-28:** Eliminar categoría | RNF-04 | CU-07 | P 2.0 | `categorias` (`ON DELETE RESTRICT`) | HU-03 / CP-28 |
| **N-03** | **RF-29:** Registrar talla | RNF-14 | CU-07 | P 2.0 | `tallas` (`UNIQUE nombre`) | HU-03 / CP-29 |
| **N-03** | **RF-30:** Modificar talla | RNF-14 | CU-07 | P 2.0 | `tallas` | HU-03 / CP-30 |
| **N-03** | **RF-31:** Registrar color | RNF-14 | CU-07 | P 2.0 | `colores` (`codigo_hex`) | HU-03 / CP-31 |
| **N-03** | **RF-32:** Modificar color | RNF-14 | CU-07 | P 2.0 | `colores` | HU-03 / CP-32 |
| **N-03** | **RF-33:** Registrar marca | RNF-14 | CU-07 | P 2.0 | `marcas` (`UNIQUE nombre`) | HU-03 / CP-33 |
| **N-03** | **RF-34:** Modificar marca | RNF-14 | CU-07 | P 2.0 | `marcas` | HU-03 / CP-34 |
| **N-05** | **RF-35:** Búsqueda en tiempo real | RNF-11, RNF-13 | CU-04 | P 2.0 | `ft_productos_busqueda` (`FULLTEXT`) | HU-06 / CP-35 |
| **N-05** | **RF-36:** Filtrar por categoría | RNF-05 | CU-04 | P 2.0 | `GET /api/v1/inventario?categoria_id=` | HU-06 / CP-36 |
| **N-05** | **RF-37:** Filtrar por talla | RNF-05 | CU-04 | P 2.0 | `GET /api/v1/inventario?talla_id=` | HU-06 / CP-37 |
| **N-05** | **RF-38:** Filtrar por marca | RNF-05 | CU-04 | P 2.0 | `GET /api/v1/inventario?marca_id=` | HU-06 / CP-38 |
| **N-05** | **RF-39:** Filtrar por rango de precio | RNF-11 | CU-04 | P 2.0 | `productos.precio_venta BETWEEN ? AND ?` | HU-05 / CP-39 |
| **N-03** | **RF-74:** Catálogos maestros cerrados | RNF-04, RNF-14 | CU-07 | P 2.0 | DS-02 / D2 (`categorias`, `marcas`, `tallas`, `colores`) | HU-03 / CP-74 |
| **N-05** | **RF-75:** Filtros dinámicos combinables | RNF-11, RNF-13 | CU-04 | P 2.0 | Query Builder parametrizado `AND` | HU-06 / CP-75 |
| **N-04** | **RF-77:** Alertas reposición por local | RNF-12 | CU-06 | P 2.0 | `ObtenerAlertasReposicionQuery` (`inventario` L1 vs L2) | HU-08 / CP-77 |

---

## 💳 4. Módulo 3: Registro de Ventas (17 RFs)

| Necesidad | RF | RNF | Caso de Uso | DFD | Diseño (DS / BD Real) | HU / Prueba |
|:---:|---|:---:|:---:|:---:|---|:---:|
| **N-06** | **RF-40:** Iniciar nueva venta | RNF-05 | CU-08 | P 3.0 | DS-03 / `TerminalPosView.tsx` | HU-09 / CP-40 |
| **N-06** | **RF-41:** Agregar prendas a la venta | RNF-11 | CU-08 | P 3.1 | DS-03 / `variantes_producto`, `inventario` | HU-09 / CP-41 |
| **N-06** | **RF-42:** Modificar cantidad de prendas | RNF-11 | CU-08 | P 3.2 | DS-03 / Validador de stock local | HU-09 / CP-42 |
| **N-06** | **RF-43:** Eliminar prenda de la venta | RNF-05 | CU-08 | P 3.2 | DS-03 / Estado carrito POS | HU-09 / CP-43 |
| **N-06** | **RF-44:** Calcular total y descuentos | RNF-11 | CU-08 | P 3.2 | DS-03 / `ventas` (`subtotal`, `descuento`, `total`) | HU-09 / CP-44 |
| **N-06** | **RF-45:** Seleccionar medio de pago | RNF-05 | CU-08 | P 3.3 | DS-03 / `metodos_pago`, `pagos_venta` | HU-10 / CP-45 |
| **N-06** | **RF-46:** Registrar cobro y cambio | RNF-11 | CU-08 | P 3.3 | DS-03 / `pagos_venta` (`monto_recibido`, `vuelto`) | HU-10 / CP-46 |
| **N-06** | **RF-47:** Confirmar y registrar venta | RNF-08, RNF-11 | CU-08 | P 3.3 | DS-03 / Transacción ACID `POST /api/v1/ventas` | HU-09 / CP-47 |
| **N-07** | **RF-48:** Generar ticket digital | RNF-01, RNF-04 | CU-09 | P 3.5 | DS-03 / `ventas.numero_ticket` (`TICK-L{n}-XXXXXX`) | HU-11 / CP-48 |
| **N-07** | **RF-49:** Imprimir ticket térmico/PDF | RNF-05 | CU-09 | P 3.5 | DS-03 / `TicketGeneratorService` (80mm/PDF) | HU-11 / CP-49 |
| **N-07** | **RF-50:** Enviar ticket por WhatsApp/correo | RNF-14 | CU-09 | P 3.5 | Enlace seguro WhatsApp / correo | HU-11 / CP-50 |
| **N-07** | **RF-51:** Consultar historial de ventas | RNF-04, RNF-11 | CU-11 | P 3.0 | `GET /api/v1/ventas` (`ventas.estado`) | HU-12 / CP-51 |
| **N-07** | **RF-52:** Consultar detalle de venta | RNF-11 | CU-11 | P 3.0 | `GET /api/v1/ventas/{id}` (`detalle_ventas`, `pagos_venta`) | HU-12 / CP-52 |
| **N-07** | **RF-53:** Anular venta (exclusivo Admin) | RNF-02, RNF-04 | CU-12 | P 3.0 | **DS-08** / `PATCH /api/v1/ventas/{id}/anular` + `ajustes_inventario` + `auditoria` | HU-12 / CP-53 |
| **N-08** | **RF-54:** Operar en modo offline | RNF-09, RNF-14 | CU-10 | P 3.0 | Service Worker PWA + IndexedDB (`sincronizado_nube = 0`) | HU-13 / CP-54 |
| **N-08** | **RF-55:** Sincronizar ventas offline | RNF-09, RNF-10 | CU-10 | P 3.0 | `POST /api/v1/ventas/sincronizar-lote` (`sincronizado_nube = 1`) | HU-14 / CP-55 |
| **N-07** | **RF-76:** Tickets internos sin SUNAT | RNF-04, RNF-14 | CU-09 | P 3.5 | DS-03 / Leyenda control interno sin valor tributario | HU-11 / CP-76 |

---

## 📊 5. Módulo 4: Reportes y Análisis Estratégico (11 RFs)

| Necesidad | RF | RNF | Caso de Uso | DFD | Diseño (DS / BD Real) | HU / Prueba |
|:---:|---|:---:|:---:|:---:|---|:---:|
| **N-09** | **RF-56:** Reporte ventas por fechas | RNF-11 | CU-13 | P 4.0 | DS-05 / `GET /api/v1/reportes/ventas` (`estado='COMPLETADA'`) | HU-17 / CP-56 |
| **N-09** | **RF-57:** Reporte ventas por local | RNF-11, RNF-12 | CU-13 | P 4.0 | DS-05 / `GROUP BY local_id` | HU-17 / CP-57 |
| **N-09** | **RF-58:** Reporte ventas por vendedor | RNF-04 | CU-13 | P 4.0 | DS-05 / `GROUP BY usuario_id` | HU-17 / CP-58 |
| **N-09** | **RF-59:** Identificar prendas más vendidas | RNF-11 | CU-14 | P 4.0 | DS-05 / `GET /api/v1/reportes/ranking` (`DESC`) | HU-17 / CP-59 |
| **N-09** | **RF-60:** Identificar prendas baja rotación | RNF-11 | CU-14 | P 4.0 | `inventario` vs `detalle_ventas` (30/60 días) | HU-17 / CP-60 |
| **N-09** | **RF-61:** Reporte de ingresos totales | RNF-11 | CU-13 | P 4.0 | DS-05 / `SUM(ventas.total)` excluyendo anuladas | HU-17 / CP-61 |
| **N-09** | **RF-62:** Filtrar por categoría/marca y presets | RNF-11 | CU-13 | P 4.0 | DS-05 / `reportes_configuracion` | HU-17 / CP-62 |
| **N-09** | **RF-63:** Exportar reportes a PDF | RNF-05 | CU-14 | P 4.0 | DS-05 / `ReportExporterService` (DomPDF) | HU-17 / CP-63 |
| **N-09** | **RF-64:** Exportar reportes a Excel | RNF-05 | CU-14 | P 4.0 | DS-05 / `ReportExporterService` (PhpSpreadsheet) | HU-17 / CP-64 |
| **N-09** | **RF-65:** Panel gráfico de control | RNF-05, RNF-11 | CU-13 | P 4.0 | DS-05 / Recharts / Chart.js | HU-17 / CP-65 |
| **N-09** | **RF-66:** Comparativo entre locales | RNF-11, RNF-12 | CU-13 | P 4.0 | DS-05 / Comparativa Local 1 vs Local 2 | HU-17 / CP-66 |

---

## 🌐 6. Módulo 5: Catálogo Digital Web Público (6 RFs)

| Necesidad | RF | RNF | Caso de Uso | DFD | Diseño (DS / BD Real) | HU / Prueba |
|:---:|---|:---:|:---:|:---:|---|:---:|
| **N-10** | **RF-67:** Catálogo público sin login | RNF-05 | CU-15 | P 5.0 | **DS-07** / `GET /api/v1/catalogo` (sin `precio_compra`) | HU-15 / CP-67 |
| **N-10** | **RF-68:** Filtrar por categoría, talla y color | RNF-05, RNF-11, RNF-13 | CU-15 | P 5.0 | **DS-07** / `GET /api/v1/catalogo` + `/buscar` (`FULLTEXT`) | HU-15 / CP-68 |
| **N-10** | **RF-69:** Ficha de prenda con fotos HD | RNF-11 | CU-15 | P 5.0 | **DS-07** / `imagenes_producto` | HU-15 / CP-69 |
| **N-10** | **RF-70:** Disponibilidad física por tienda | RNF-11, RNF-12 | CU-15 | P 5.0 | **DS-07** / `inventario.stock_actual`, `locales` | HU-16 / CP-70 |
| **N-10** | **RF-71:** Compartir ficha de prenda | RNF-14 | CU-15 | P 5.0 | **DS-07** / MetaTags OpenGraph + WhatsApp | HU-16 / CP-71 |
| **N-10** | **RF-72:** Aplicación web responsiva | RNF-06, RNF-13 | CU-15 | P 5.0 | **DS-07** / Tailwind CSS Mobile-first (`360 px+`) | HU-15 / CP-72 |

---

## 🛡️ 7. Requisitos No Funcionales ISO/IEC 25010 (`RNF-01` a `RNF-14`)

| ID RNF | Requisito No Funcional | Categoría ISO 25010 / OWASP | Mecanismo Arquitectónico / BD | Caso de Prueba |
|:---:|---|---|---|:---:|
| **RNF-01** | Copias de seguridad automáticas | Fiabilidad (Recuperabilidad) | Backups diarios desatendidos + restauración verificada (`RPO <= 24 h`) | `CP-NF-01` |
| **RNF-02** | Control de acceso basado en roles (RBAC) | Seguridad / OWASP A01 | Middleware `CheckRole`, roles `ADMINISTRADOR`/`VENDEDOR` y alcance por `local_id` | `CP-NF-02` |
| **RNF-03** | Encriptación de contraseñas y HTTPS | Seguridad / OWASP A02 | Bcrypt coste >= 12 en PHP (`password_hash`) con salt único + TLS/HSTS | `CP-NF-03` |
| **RNF-04** | Auditoría y trazabilidad de operaciones | Seguridad (No repudio) | Tabla `auditoria` (`INSERT ONLY`) y borrado lógico (`activo = 0` / `ANULADA`) | `CP-NF-04` |
| **RNF-05** | Interfaz intuitiva y usabilidad operativa | Usabilidad | Flujo POS <= 3 clics y cobro `< 60 s` | `CP-NF-05` |
| **RNF-06** | Diseño responsivo Mobile-first | Compatibilidad / Usabilidad | Tailwind CSS `360px+` sin desbordamientos y WCAG 2.1 AA | `CP-NF-06` |
| **RNF-07** | Mensajes de retroalimentación seguros | Seguridad / Usabilidad | Errores genéricos en login (`HTTP 401`) y validación de formularios | `CP-NF-07` |
| **RNF-08** | Estabilidad y concurrencia transaccional | Fiabilidad (Disponibilidad) | Transacciones ACID InnoDB con `SELECT ... FOR UPDATE` anti-sobreventa | `CP-NF-08` |
| **RNF-09** | Funcionamiento offline en terminal POS | Fiabilidad (Tolerancia a fallos) | PWA Service Worker + IndexedDB (`OFF-...`, `sincronizado_nube = 0`) | `CP-NF-09` |
| **RNF-10** | Sincronización automática idempotente | Fiabilidad | `POST /api/v1/ventas/sincronizar-lote` con clave idempotente (`client_uuid`) | `CP-NF-10` |
| **RNF-11** | Tiempo de respuesta óptimo | Eficiencia de desempeño | Índices compuestos/`FULLTEXT`, búsqueda `< 1 s`, POS `< 2 s`, PDF `< 5 s` | `CP-NF-11` |
| **RNF-12** | Soporte nativo para múltiples sucursales | Mantenibilidad (Escalabilidad) | Modelo relacional `locales` + `inventario(local_id, variante_id)` sin hardcode | `CP-NF-12` |
| **RNF-13** | Escalabilidad del catálogo y anti SQLi/XSS | Desempeño / OWASP A03 | Hasta 10,000 prendas, prepared statements PDO y escape React/DOMPurify | `CP-NF-13` |
| **RNF-14** | Modularidad y seguridad de precios API | Mantenibilidad / OWASP API3 | Clean Architecture + CQRS; cálculo de `precio_venta` exclusivamente en servidor | `CP-NF-14` |

---

## 📊 8. Estadísticas Verificadas de Cobertura

| Métrica de Trazabilidad | Cantidad Oficial | Cobertura |
|---|:---:|:---:|
| **Necesidades del Negocio** | 10 (`N-01` a `N-10`) | 100% |
| **Requisitos Funcionales** | 77 (`RF-01` a `RF-77`) | 100% |
| **Requisitos No Funcionales** | 14 (`RNF-01` a `RNF-14`) | 100% (`CP-NF-01` a `CP-NF-14`) |
| **Casos de Uso** | 15 (`CU-01` a `CU-15`) | 100% |
| **Diagramas de Secuencia** | 8 (`DS-01` a `DS-08`) | 100% referenciados |
| **Tablas Físicas (`schema.sql`)** | 17 Tablas en 3FN | 100% trazadas |
| **Historias de Usuario (Scrum)** | 18 HUs (94 SP en 4 Sprints) | 100% de RFs cubiertos |
| **Casos de Prueba (IEEE 829)** | 77 Funcionales + 14 No Funcionales = **91 CPs** | 100% diseñados (`⏳ Pendiente` de ejecución en fase de código) |
