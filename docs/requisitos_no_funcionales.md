# Requisitos No Funcionales — SYSELL Web

**Proyecto:** Sistema de Gestión Comercial — Tienda de Ropa para Varón (*Machi's*)  
**Versión:** 2.2 (Estandarizada bajo ISO/IEC 25010 y sincronizada con Matriz de Trazabilidad)  
**Fecha:** Octubre 2026  
**Cobertura:** 14 Requisitos No Funcionales Oficiales (`RNF-01` a `RNF-14`)  

---

## Índice de Categorías (ISO/IEC 25010)

1. [Seguridad y Confiabilidad de Datos (RNF-01 a RNF-04)](#seguridad-y-confiabilidad-de-datos-rnf-01-a-rnf-04)
2. [Usabilidad y Experiencia de Usuario (RNF-05 a RNF-07)](#usabilidad-y-experiencia-de-usuario-rnf-05-a-rnf-07)
3. [Fiabilidad, Disponibilidad y Rendimiento (RNF-08 a RNF-11)](#fiabilidad-disponibilidad-y-rendimiento-rnf-08-a-rnf-11)
4. [Escalabilidad, Compatibilidad y Mantenibilidad (RNF-12 a RNF-14)](#escalabilidad-compatibilidad-y-mantenibilidad-rnf-12-a-rnf-14)

---

## Seguridad y Confiabilidad de Datos (RNF-01 a RNF-04)

> Requisitos que garantizan la protección de la información, el control de acceso por privilegios, el respaldo continuo y la auditabilidad inmutable.

---

### RNF-01 — Copias de seguridad automáticas

**Característica ISO/IEC 25010:** Fiabilidad (Recuperabilidad)  
**Descripción:** El sistema deberá ejecutar copias de seguridad automáticas diarias de la base de datos en almacenamiento en la nube y un respaldo consolidado mensual, sin interrumpir la operación comercial.  
**Prioridad:** Alta

**Criterios de Verificación:**
- El sistema genera un backup incremental/completo diario de forma desatendida fuera de horas pico y conserva un respaldo consolidado mensual.
- Los respaldos se almacenan cifrados en una ubicación externa segura accesible solo por el Administrador.
- Se valida periódicamente la restauración íntegra de un respaldo en entorno de pruebas (`RPO <= 24 h`).

---

### RNF-02 — Control de acceso basado en roles (RBAC)

**Característica ISO/IEC 25010:** Seguridad (Confidencialidad y Responsabilidad)  
**Descripción:** El sistema deberá aplicar niveles de acceso diferenciados según el rol oficial del usuario (`ADMINISTRADOR` vs. `VENDEDOR`), validando los permisos mediante middleware y políticas en el servidor.  
**Prioridad:** Alta

**Criterios de Verificación:**
- El rol `ADMINISTRADOR` tiene acceso completo a catálogos maestros, gestión de usuarios, ajustes de inventario, anulación de ventas, auditoría y reportes gerenciales.
- El rol `VENDEDOR` solo accede a Terminal POS, consulta de stock multilocal y consulta del historial de ventas de su local.
- Todo intento de un `VENDEDOR` de consumir endpoints administrativos es rechazado por el backend con `HTTP 403 Forbidden`.

---

### RNF-03 — Encriptación de contraseñas y transporte seguro

**Característica ISO/IEC 25010:** Seguridad (Confidencialidad)  
**Descripción:** Las contraseñas de usuarios deberán almacenarse exclusivamente como hashes criptográficos irreversibles con salt individual y toda comunicación deberá viajar cifrada mediante HTTPS/TLS.  
**Prioridad:** Alta

**Criterios de Verificación:**
- Las contraseñas se almacenan utilizando `Bcrypt` (coste mínimo 12) o `Argon2id` con salt único por cuenta; nunca en texto plano ni en logs.
- No es posible recuperar la contraseña original a partir de la tabla `usuarios`.
- Al restablecer o cambiar una contraseña, el hash previo y los tokens activos del usuario se invalidan de inmediato.
- El tráfico en producción exige HTTPS/TLS con encabezado HSTS.

---

### RNF-04 — Auditoría y trazabilidad de operaciones

**Característica ISO/IEC 25010:** Seguridad (No repudio y Trazabilidad)  
**Descripción:** Toda operación crítica del sistema (inicios de sesión, bloqueos, gestión de usuarios, modificaciones de prendas, ajustes/transferencias de inventario, ventas y anulaciones) deberá quedar registrada de forma inmutable con usuario, fecha, hora, IP y detalle JSON.  
**Prioridad:** Alta

**Criterios de Verificación:**
- La tabla `auditoria` registra eventos críticos en modo `INSERT ONLY` (sin endpoints ni permisos de `UPDATE` o `DELETE`).
- Las entidades con historial transaccional (`usuarios`, `productos`, `ventas`) aplican borrado lógico o estado `ANULADA`, prohibiendo su eliminación física.
- El Administrador puede filtrar y consultar la bitácora de auditoría en cualquier momento.

---

## Usabilidad y Experiencia de Usuario (RNF-05 a RNF-07)

> Requisitos que aseguran facilidad de aprendizaje, rapidez en mostrador y adaptabilidad a dispositivos móviles.

---

### RNF-05 — Interfaz intuitiva y usabilidad operativa

**Característica ISO/IEC 25010:** Usabilidad (Operabilidad y Capacidad de aprendizaje)  
**Descripción:** El sistema deberá ofrecer una interfaz clara, en español y orientada a la rapidez comercial, sin requerir capacitación técnica extensa para el personal de tienda.  
**Prioridad:** Alta

**Criterios de Verificación:**
- Un vendedor nuevo completa una venta en mostrador en menos de 1 minuto tras una capacitación inicial menor a 30 minutos.
- Las acciones principales (POS, inventario, reportes) son accesibles en máximo 3 clics desde la pantalla inicial.
- Cumple contraste mínimo WCAG 2.1 AA y solicita confirmación explícita ante acciones destructivas.

---

### RNF-06 — Diseño responsivo Mobile-first

**Característica ISO/IEC 25010:** Usabilidad / Portabilidad (Adaptabilidad)  
**Descripción:** El sistema y el catálogo digital público deberán seguir un diseño responsivo *Mobile-first*, adaptándose sin desbordamientos a teléfonos, tablets y monitores de escritorio.  
**Prioridad:** Alta

**Criterios de Verificación:**
- La interfaz se renderiza correctamente desde `360 px` hasta `1920 px` de ancho (breakpoints: 640, 768, 1024 y 1280 px).
- Los controles interactivos tienen dimensiones táctiles adecuadas y no requieren zoom horizontal para lectura u operación.

---

### RNF-07 — Mensajes de retroalimentación claros y seguros

**Característica ISO/IEC 25010:** Usabilidad / Seguridad (Protección contra errores)  
**Descripción:** El sistema deberá entregar retroalimentación inmediata ante cada operación exitosa o fallida, evitando filtrar información interna en errores de autenticación o servidor.  
**Prioridad:** Media

**Criterios de Verificación:**
- Toda acción exitosa muestra confirmación visual visible en menos de 500 ms.
- Los errores de validación indican con claridad el campo afectado y cómo corregirlo.
- Los errores de inicio de sesión retornan un mensaje genérico (`"Credenciales inválidas"`) sin revelar si falló el usuario o la contraseña.

---

## Fiabilidad, Disponibilidad y Rendimiento (RNF-08 a RNF-11)

> Requisitos que garantizan estabilidad transaccional, continuidad operativa ante cortes de red y tiempos de respuesta ágiles.

---

### RNF-08 — Estabilidad y disponibilidad operativa

**Característica ISO/IEC 25010:** Fiabilidad (Madurez y Disponibilidad)  
**Descripción:** El sistema deberá mantener estabilidad continua durante el horario comercial, garantizando atomicidad transaccional ACID en operaciones críticas y recuperación controlada ante fallos.  
**Prioridad:** Alta

**Criterios de Verificación:**
- Todas las ventas, anulaciones y ajustes de inventario se ejecutan dentro de transacciones ACID en MySQL InnoDB con bloqueo pesimista (`SELECT ... FOR UPDATE`) para impedir saldos negativos por concurrencia.
- Ante fallos inesperados se ejecuta `ROLLBACK` automático sin dejar datos parciales ni inconsistentes.
- Los errores críticos del servidor quedan registrados en logs técnicos para diagnóstico.

---

### RNF-09 — Funcionamiento sin conexión a internet (Modo Offline)

**Característica ISO/IEC 25010:** Fiabilidad (Tolerancia a fallos)  
**Descripción:** El terminal POS deberá operar localmente de forma temporal ante caídas de Internet, almacenando ventas en el navegador mediante IndexedDB y Service Workers.  
**Prioridad:** Alta

**Criterios de Verificación:**
- Ante pérdida de red, el POS conmuta automáticamente a modo offline con indicador visual visible y permite registrar al menos 50 ventas locales.
- Genera tickets provisionales con numeración offline diferenciada sin detener la atención en mostrador.
- Detecta automáticamente el restablecimiento de la conectividad.

---

### RNF-10 — Sincronización automática con la nube

**Característica ISO/IEC 25010:** Fiabilidad (Integridad de sincronización)  
**Descripción:** El sistema deberá sincronizar automáticamente las ventas registradas en modo offline hacia el servidor central al recuperar la conexión, de forma ordenada e idempotente.  
**Prioridad:** Alta

**Criterios de Verificación:**
- La sincronización en lote se inicia automáticamente al detectar red activa, respetando el orden cronológico y previniendo duplicados.
- Actualiza el campo `sincronizado_nube = 1`, asigna correlativos definitivos y consolida el stock en la BD central.
- Si existe discrepancia de stock por ventas concurrentes durante el corte, registra una alerta de auditoría para el Administrador sin perder la venta.

---

### RNF-11 — Tiempo de respuesta óptimo

**Característica ISO/IEC 25010:** Eficiencia de desempeño (Comportamiento temporal)  
**Descripción:** El sistema deberá responder con latencias acotadas que no entorpezcan la atención en mostrador ni la navegación del catálogo web.  
**Prioridad:** Alta

**Criterios de Verificación:**
- Las búsquedas predictivas, consultas de inventario y confirmaciones de venta POS se completan en **menos de 2 segundos** (búsqueda predictiva `< 1 s`).
- La carga inicial de la interfaz web (LCP) no supera los **2.5 segundos**.
- La generación y exportación de reportes analíticos para periodos de hasta 12 meses se completa en **menos de 5 segundos**.

---

## Escalabilidad, Compatibilidad y Mantenibilidad (RNF-12 a RNF-14)

> Requisitos que aseguran el crecimiento del negocio en locales, volumen de catálogo e integraciones futuras bajo una arquitectura limpia.

---

### RNF-12 — Soporte nativo para múltiples sucursales

**Característica ISO/IEC 25010:** Escalabilidad (Adaptabilidad organizacional)  
**Descripción:** El sistema deberá soportar de forma nativa los dos locales actuales de *Machi's* y permitir la incorporación de nuevas sucursales en el futuro sin rediseño estructural ni cambios de código base.  
**Prioridad:** Media

**Criterios de Verificación:**
- El stock (`inventario`), ventas (`ventas`), ajustes (`ajustes_inventario`) y usuarios (`usuarios`) están desacoplados mediante llave foránea `local_id` hacia `locales`.
- Agregar un tercer o cuarto local comercial se realiza mediante configuración de datos sin afectar la operación de los locales existentes.

---

### RNF-13 — Escalabilidad del catálogo y compatibilidad web

**Característica ISO/IEC 25010:** Eficiencia y Compatibilidad (Capacidad y Coexistencia)  
**Descripción:** El sistema deberá soportar catálogos en crecimiento sin degradación del rendimiento y operar consistentemente en los principales navegadores modernos.  
**Prioridad:** Media

**Criterios de Verificación:**
- Mantiene los umbrales de `RNF-11` con catálogos de hasta **10,000 productos** (y sus variantes) gracias a índices compuestos, índice `FULLTEXT` y paginación en consultas.
- Opera correctamente en las últimas 2 versiones estables de Google Chrome, Microsoft Edge, Mozilla Firefox y Apple Safari (escritorio y móvil).

---

### RNF-14 — Modularidad y extensibilidad de integraciones

**Característica ISO/IEC 25010:** Mantenibilidad / Interoperabilidad  
**Descripción:** El sistema deberá construirse bajo **Clean Architecture + CQRS** y una **API RESTful versionada (`/api/v1/`)**, facilitando la mantenibilidad y futuras integraciones externas (mensajería, pasarelas o facturación electrónica).  
**Prioridad:** Media

**Criterios de Verificación:**
- La Capa de Dominio no depende de Laravel, React ni del motor SQL; cada Command/Query posee un único Handler desacoplado.
- La API expone contratos JSON estandarizados bajo `/api/v1/` que permiten integrar enlaces de WhatsApp, exportadores PDF/Excel y futuras pasarelas sin modificar el núcleo del dominio.
