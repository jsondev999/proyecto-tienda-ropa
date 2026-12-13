# Especificación de Necesidades del Negocio y de Usuario

**Proyecto:** Sistema de Gestión Comercial — Tienda de Ropa para Varón (*Machi's*, SYSELL Web v2.0)  
**Versión:** 2.2 (Sincronizada con RNF-01..RNF-14 ISO/IEC 25010 y 77 RFs Oficiales)  
**Fecha:** Octubre 2026  

---

## 📋 1. Catálogo General de Necesidades de Negocio

| ID | Nombre de la Necesidad | Actor Principal | Módulo de Negocio Relacionado |
|---|---|---|---|
| **N-01** | Control de acceso seguro y diferenciado | Administrador / Vendedor | M1 — Autenticación y Seguridad |
| **N-02** | Administración centralizada de usuarios | Administrador | M1 — Autenticación y Seguridad |
| **N-03** | Estandarización de atributos de prendas | Administrador | M2 — Gestión de Inventario |
| **N-04** | Control y abastecimiento de stock multisede | Administrador / Vendedor | M2 — Gestión de Inventario |
| **N-05** | Búsqueda ágil de prendas en mostrador | Vendedor | M2 — Gestión de Inventario |
| **N-06** | Procesamiento rápido de transacciones comerciales | Vendedor | M3 — Registro de Ventas |
| **N-07** | Emisión y respaldo de comprobantes internos | Vendedor / Cliente | M3 — Registro de Ventas |
| **N-08** | Continuidad operativa ante caídas de red | Vendedor | M3 — Registro de Ventas |
| **N-09** | Análisis gerencial del rendimiento comercial | Administrador | M4 — Reportes y Análisis |
| **N-10** | Exposición pública y digital de productos | Cliente / Administrador | M5 — Catálogo Digital Web |

---

## 🔍 2. Detalle y Desglose de Necesidades de Negocio

---

### N-01 — Control de acceso seguro y diferenciado

* **Declaración:** El personal de la tienda (Administrador y Vendedor) necesita acceder al sistema mediante credenciales personales y roles diferenciados para proteger la información comercial sensible y evitar operaciones no autorizadas.

#### Desglose de Elementos:
| Elemento | Contenido |
|---|---|
| **Actor/Interesado** | Administrador y Vendedor |
| **Necesidad** | Identificarse y acceder de manera segura mediante roles |
| **Objeto** | Módulos del sistema de gestión comercial |
| **Propósito** | Proteger la confidencialidad de la información y prevenir operaciones no autorizadas |

#### Árbol de Derivación:
```text
N-01
│
├── RF-01 Solicitar nombre de usuario
├── RF-02 Solicitar contraseña
├── RF-03 Autenticar usuario
├── RF-04 Validar credenciales
├── RF-05 Denegar acceso erróneo
├── RF-06 Bloquear cuenta por intentos
├── RF-07 Asignar roles (Administrador y Vendedor)
├── RF-08 Restringir funciones según rol
├── RF-09 Cerrar sesión de usuario
│
├── RNF-02 Control de acceso basado en roles (RBAC)
├── RNF-03 Encriptación de contraseñas y transporte seguro
├── RNF-04 Auditoría y trazabilidad de operaciones
└── RNF-07 Mensajes de retroalimentación claros y seguros
```

---

### N-02 — Administración centralizada de usuarios y cuentas

* **Declaración:** El Administrador de la tienda necesita gestionar el ciclo de vida de las cuentas de usuario y restablecer contraseñas de forma centralizada para garantizar que solo los colaboradores activos tengan acceso operativo.

#### Desglose de Elementos:
| Elemento | Contenido |
|---|---|
| **Actor/Interesado** | Administrador |
| **Necesidad** | Crear, listar, modificar, suspender, desbloquear y restablecer credenciales de usuarios |
| **Objeto** | Cuentas de acceso de los colaboradores |
| **Propósito** | Mantener el control administrativo del personal con acceso al sistema |

#### Árbol de Derivación:
```text
N-02
│
├── RF-10 Crear nuevo usuario
├── RF-11 Listar usuarios registrados
├── RF-12 Modificar datos de usuario
├── RF-13 Desactivar cuenta de usuario
├── RF-14 Desbloquear cuenta de usuario
├── RF-73 Resetear contraseña por Administrador
│
├── RNF-02 Control de acceso basado en roles (RBAC)
├── RNF-03 Encriptación de contraseñas y transporte seguro
└── RNF-04 Auditoría y trazabilidad de operaciones
```

---

### N-03 — Estandarización de atributos y catálogo maestro de prendas

* **Declaración:** El Administrador necesita administrar catálogos maestros controlados de marcas, tallas, colores y categorías para evitar inconsistencias de datos por texto libre y uniformizar la clasificación de la ropa masculina.

#### Desglose de Elementos:
| Elemento | Contenido |
|---|---|
| **Actor/Interesado** | Administrador |
| **Necesidad** | Gestionar y parametrizar catálogos maestros cerrados |
| **Objeto** | Atributos de prendas (categorías, tallas, colores, marcas) |
| **Propósito** | Garantizar la integridad de los datos y evitar registros duplicados o ambiguos |

#### Árbol de Derivación:
```text
N-03
│
├── RF-26 Registrar categoría
├── RF-27 Modificar categoría
├── RF-28 Eliminar categoría
├── RF-29 Registrar talla
├── RF-30 Modificar talla
├── RF-31 Registrar color
├── RF-32 Modificar color
├── RF-33 Registrar marca
├── RF-34 Modificar marca
├── RF-74 Catálogos maestros cerrados gestionados por Administrador
│
├── RNF-04 Auditoría y trazabilidad de operaciones
└── RNF-14 Modularidad y extensibilidad de integraciones
```

---

### N-04 — Control y abastecimiento de existencias multisede

* **Declaración:** El Administrador y los Vendedores necesitan monitorear el stock de prendas discriminado por cada uno de los dos locales comerciales para prevenir desabastecimientos y coordinar traslados oportunamente.

#### Desglose de Elementos:
| Elemento | Contenido |
|---|---|
| **Actor/Interesado** | Administrador y Vendedores de cada local |
| **Necesidad** | Monitorear existencias físicas en tiempo real por sucursal |
| **Objeto** | Niveles de stock de prendas masculinas por local comercial |
| **Propósito** | Evitar quiebres de stock y facilitar la reposición inteligente de mercadería |

#### Árbol de Derivación:
```text
N-04
│
├── RF-15 Registrar prenda
├── RF-16 Modificar prenda
├── RF-17 Eliminar prenda
├── RF-18 Consultar prenda por SKU o nombre
├── RF-19 Registrar stock inicial por local
├── RF-20 Actualizar stock por ingreso, ajuste o transferencia
├── RF-21 Descontar stock tras venta
├── RF-22 Consultar stock disponible por local
├── RF-23 Emitir alertas de bajo stock
├── RF-24 Configurar umbral de stock mínimo
├── RF-25 Notificar stock crítico al Administrador
├── RF-77 Alertas de reposición entre locales
│
├── RNF-08 Estabilidad y disponibilidad operativa (ACID)
├── RNF-11 Tiempo de respuesta óptimo (< 2 segundos)
└── RNF-12 Soporte nativo para múltiples sucursales
```

---

### N-05 — Búsqueda ágil de prendas en mostrador

* **Declaración:** El Vendedor necesita buscar y filtrar prendas rápidamente por múltiples criterios simultáneos (talla, color, marca, categoría, rango de precio y local) para atender a los clientes con rapidez en el punto de atención.

#### Desglose de Elementos:
| Elemento | Contenido |
|---|---|
| **Actor/Interesado** | Administrador y Vendedor |
| **Necesidad** | Localizar prendas y consultar disponibilidad mediante filtros combinables |
| **Objeto** | Catálogo interno de prendas e inventario disponible |
| **Propósito** | Reducir el tiempo de espera del cliente en el local comercial |

#### Árbol de Derivación:
```text
N-05
│
├── RF-35 Búsqueda en tiempo real
├── RF-36 Filtrar por categoría
├── RF-37 Filtrar por talla
├── RF-38 Filtrar por marca
├── RF-39 Filtrar por rango de precio
├── RF-75 Filtros dinámicos combinables
│
├── RNF-05 Interfaz intuitiva y usabilidad operativa
├── RNF-11 Tiempo de respuesta óptimo (< 2 segundos)
└── RNF-13 Escalabilidad del catálogo y compatibilidad web
```

---

### N-06 — Procesamiento rápido de transacciones comerciales en caja

* **Declaración:** El Vendedor necesita registrar las ventas del mostrador admitiendo diversos medios de pago (efectivo, tarjetas, billeteras digitales) para agilizar el cobro y mantener el control preciso de las transacciones.

#### Desglose de Elementos:
| Elemento | Contenido |
|---|---|
| **Actor/Interesado** | Vendedor y Administrador |
| **Necesidad** | Registrar cobros y asociar medios de pago simples o mixtos |
| **Objeto** | Carrito de venta, precios, descuentos y medios de pago |
| **Propósito** | Maximizar la velocidad de cobro y asegurar la exactitud de los ingresos |

#### Árbol de Derivación:
```text
N-06
│
├── RF-40 Iniciar nueva venta
├── RF-41 Agregar prendas a la venta
├── RF-42 Modificar cantidad de prendas
├── RF-43 Eliminar prenda de la venta
├── RF-44 Calcular total y descuentos
├── RF-45 Seleccionar medio de pago (efectivo, tarjeta, billetera digital)
├── RF-46 Registrar cobro y cambio
├── RF-47 Confirmar y registrar venta
│
├── RNF-05 Interfaz intuitiva y usabilidad operativa
├── RNF-08 Estabilidad y disponibilidad operativa (ACID)
└── RNF-11 Tiempo de respuesta óptimo (< 2 segundos)
```

---

### N-07 — Emisión y respaldo de comprobantes de venta internos

* **Declaración:** El Vendedor y el Cliente necesitan contar con un ticket digital interno de venta para sustentar la transacción comercial de forma digital o impresa sin incurrir en complejidades tributarias externas.

#### Desglose de Elementos:
| Elemento | Contenido |
|---|---|
| **Actor/Interesado** | Vendedor, Administrador y Cliente |
| **Necesidad** | Generar, emitir, consultar y controlar comprobantes internos de venta |
| **Objeto** | Ticket digital interno de venta con detalle de prendas y local |
| **Propósito** | Brindar transparencia al comprador y conservar el respaldo auditable de la venta |

#### Árbol de Derivación:
```text
N-07
│
├── RF-48 Generar ticket digital
├── RF-49 Imprimir ticket térmico o PDF
├── RF-50 Enviar ticket por WhatsApp o correo
├── RF-51 Consultar historial de ventas
├── RF-52 Consultar detalle de venta
├── RF-53 Anular venta (exclusivo Administrador)
├── RF-76 Tickets internos sin SUNAT
│
├── RNF-01 Copias de seguridad automáticas (diarias)
├── RNF-04 Auditoría y trazabilidad de operaciones
└── RNF-14 Modularidad y extensibilidad de integraciones
```

---

### N-08 — Continuidad operativa ante caídas o inestabilidad de red

* **Declaración:** El Vendedor necesita continuar registrando ventas en mostrador aun cuando falle temporalmente la conexión a Internet para no detener la atención comercial física.

#### Desglose de Elementos:
| Elemento | Contenido |
|---|---|
| **Actor/Interesado** | Vendedor |
| **Necesidad** | Operar la venta en modo local/desconectado temporal y sincronizar automáticamente |
| **Objeto** | Datos de la venta en curso y cola local de sincronización (IndexedDB) |
| **Propósito** | Garantizar la continuidad del negocio ante contingencias de conectividad |

#### Árbol de Derivación:
```text
N-08
│
├── RF-54 Operar en modo offline
├── RF-55 Sincronizar ventas offline
│
├── RNF-09 Funcionamiento sin conexión a internet (Modo Offline)
├── RNF-10 Sincronización automática con la nube
└── RNF-14 Modularidad y extensibilidad de integraciones
```

---

### N-09 — Análisis gerencial del rendimiento comercial

* **Declaración:** El Administrador (propietario de la tienda) necesita generar reportes analíticos de ventas por período, prenda, vendedor y local para tomar decisiones de compra de mercadería y estrategias de precios.

#### Desglose de Elementos:
| Elemento | Contenido |
|---|---|
| **Actor/Interesado** | Administrador |
| **Necesidad** | Consolidar datos de ventas e inventario en indicadores gerenciales exportables |
| **Objeto** | Reportes consolidados, gráficos y archivos exportables (PDF / Excel) |
| **Propósito** | Fundamentar la toma de decisiones empresariales con base en datos históricos |

#### Árbol de Derivación:
```text
N-09
│
├── RF-56 Reporte de ventas por fechas
├── RF-57 Reporte de ventas por local
├── RF-58 Reporte de ventas por vendedor
├── RF-59 Identificar prendas más vendidas (ranking top)
├── RF-60 Identificar prendas de baja rotación
├── RF-61 Reporte de ingresos totales
├── RF-62 Filtrar reportes por categoría y marca
├── RF-63 Exportar reportes a PDF
├── RF-64 Exportar reportes a Excel (.xlsx)
├── RF-65 Panel gráfico de control
├── RF-66 Comparativo entre locales
│
├── RNF-11 Tiempo de respuesta óptimo (reportes < 5 segundos)
├── RNF-12 Soporte nativo para múltiples sucursales
└── RNF-14 Modularidad y extensibilidad de integraciones
```

---

### N-10 — Exposición pública y digital de productos

* **Declaración:** Los Clientes finales necesitan explorar las prendas disponibles, sus fotos en alta definición, tallas, colores, precios y disponibilidad física por local desde un navegador web sin necesidad de registrarse.

#### Desglose de Elementos:
| Elemento | Contenido |
|---|---|
| **Actor/Interesado** | Cliente (Visitante Web) |
| **Necesidad** | Navegar por el catálogo digital público de prendas masculinas |
| **Objeto** | Galería web de productos, fotos HD, descripción, tallas, colores y stock por local |
| **Propósito** | Incrementar la visibilidad del negocio y atraer clientes a los locales físicos |

#### Árbol de Derivación:
```text
N-10
│
├── RF-67 Catálogo público sin login
├── RF-68 Filtrar por categoría, talla y color
├── RF-69 Ficha de prenda con fotos HD
├── RF-70 Disponibilidad física por tienda
├── RF-71 Compartir ficha de prenda
├── RF-72 Aplicación web responsiva
│
├── RNF-05 Interfaz intuitiva y usabilidad operativa
├── RNF-06 Diseño responsivo Mobile-first
├── RNF-11 Tiempo de respuesta óptimo (LCP < 2.5 segundos)
└── RNF-13 Escalabilidad del catálogo y compatibilidad web
```

---

## 📊 3. Matriz de Cobertura de Necesidades vs. Módulos

Esta matriz verifica que el **100% de los 77 Requisitos Funcionales** responde directamente a una necesidad legítima del negocio:

| Módulo del Sistema | Necesidades que lo justifican | Rango de Requisitos | Total RF Derivados |
|---|---|:---:|:---:|
| **M1: Autenticación y Seguridad** | N-01, N-02 | `RF-01` a `RF-14`, `RF-73` | **15 RFs** |
| **M2: Gestión de Inventario** | N-03, N-04, N-05 | `RF-15` a `RF-39`, `RF-74`, `RF-75`, `RF-77` | **28 RFs** |
| **M3: Registro de Ventas** | N-06, N-07, N-08 | `RF-40` a `RF-55`, `RF-76` | **17 RFs** |
| **M4: Reportes y Análisis** | N-09 | `RF-56` a `RF-66` | **11 RFs** |
| **M5: Catálogo Digital Web** | N-10 | `RF-67` a `RF-72` | **6 RFs** |
| **Total Global** | **10 Necesidades (`N-01` a `N-10`)** | **`RF-01` a `RF-77`** | **77 Requisitos Funcionales** |
