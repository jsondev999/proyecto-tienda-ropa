# Épica 01: Seguridad, Autenticación y Control de Acceso (RBAC)

> **Módulo:** M1 — Autenticación y Seguridad  
> **Requisitos Trazables:** `RF-01` a `RF-14`, `RF-73` | `RNF-02`, `RNF-03`, `RNF-04`, `RNF-07`  
> **Casos de Uso:** `CU-01`, `CU-02`, `CU-03` | **Diagramas:** `DS-01`, `DS-06`  
> **Paquete EDT Relacionado:** `1.3.3.1 Seguridad, Auth Sanctum, Usuarios y RBAC`  

---

## Historia de Usuario: HU-01
### Título: Autenticación Sanctum, Bloqueo al 3er Fallo y Cierre de Sesión

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-01` |
| **Rol Principal** | Administrador / Vendedor |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 5 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 1 |
| **Requisitos Cubiertos** | `RF-01` a `RF-06`, `RF-09` |
| **Dependencias** | Ninguna (Historia Fundacional) |

### 1. Narrativa
```text
Como usuario del sistema (Administrador o Vendedor),
Quiero autenticarme mediante mi username único y contraseña cifrada con Bcrypt,
Para acceder únicamente a las funcionalidades de mi rol y proteger la cuenta ante intentos de fuerza bruta.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Inicio de sesión exitoso con Laravel Sanctum
* **Dado** que un usuario activo (`activo = 1`, `bloqueado = 0`) accede a la vista de Login,
* **Cuando** ingresa su `username` y contraseña válidos,
* **Entonces** el backend verifica el hash Bcrypt (`password_verify`), reinicia `intentos_fallidos = 0`, actualiza `ultimo_acceso`,
* **Y** emite una sesión segura mediante Laravel Sanctum (Cookie `HttpOnly`+CSRF para SPA o Bearer PAT para terminal POS con vigencia de 8 horas e inactividad configurable de 30 min),
* **Y** registra el evento `LOGIN_SUCCESS` en `auditoria`.

#### Escenario 2: Credenciales erróneas y bloqueo exacto al 3er intento fallido (`RF-05`, `RF-06`)
* **Dado** que una cuenta activa acumula intentos fallidos consecutivos,
* **Cuando** falla por primera o segunda vez, el sistema incrementa `intentos_fallidos` y responde `HTTP 401` con `"Credenciales inválidas"` sin revelar qué dato falló,
* **Y cuando** falla por tercera vez consecutiva (`intentos_fallidos = 3`), el sistema establece `bloqueado = 1`, registra `LOGIN_FAILED` en `auditoria` y rechaza todo intento posterior con `HTTP 403`.

#### Escenario 3: Cierre de sesión seguro (`RF-09`)
* **Dado** que un usuario autenticado pulsa "Cerrar Sesión" y confirma,
* **Cuando** se invoca `POST /api/v1/auth/logout`,
* **Entonces** el servidor revoca la sesión/token Sanctum, limpia el estado cliente y redirige al login.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Dominio:** Entidad `Usuario` (`id`, `localId`, `nombreCompleto`, `documentoIdentidad`, `username`, `passwordHash`, `rol`, `intentosFallidos`, `bloqueado`, `activo`), `UsuarioRepositoryInterface`.
* **Aplicación:** `LoginCommand` / `LoginCommandHandler`, `LogoutCommand` / `LogoutCommandHandler`, `AuthResponseDto`.
* **Infraestructura:** `EloquentUsuarioRepository`, Laravel Sanctum (modo dual SPA/API), `password_hash`/`password_verify` (Bcrypt cost 12), tabla `usuarios` y `auditoria`.
* **Presentación:** `POST /api/v1/auth/login`, `POST /api/v1/auth/logout`, `LoginView.tsx`.

---

## Historia de Usuario: HU-02
### Título: Control RBAC y Administración Centralizada de Usuarios

| Atributo | Detalle |
|---|---|
| **Identificador** | `HU-02` |
| **Rol Principal** | Administrador |
| **Prioridad MoSCoW** | **MUST HAVE** |
| **Estimación** | 5 Story Points (Fibonacci) |
| **Sprint Asignado** | Sprint 1 |
| **Requisitos Cubiertos** | `RF-07`, `RF-08`, `RF-10` a `RF-14`, `RF-73` |
| **Dependencias** | `HU-01` |

### 1. Narrativa
```text
Como Administrador de Machi's,
Quiero gestionar las cuentas de colaboradores (crear, listar, editar, desactivar, desbloquear y resetear contraseñas) asignándoles rol y local físico,
Para garantizar el principio de mínimo privilegio (RBAC) en ambas tiendas.
```

### 2. Criterios de Aceptación (Gherkin)

#### Escenario 1: Protección RBAC en backend (`RF-08`)
* **Dado** que un usuario con rol `VENDEDOR` intenta consumir cualquier endpoint administrativo (ej. `/api/v1/usuarios`, `/api/v1/reportes/ventas`, `PATCH /api/v1/ventas/{id}/anular`),
* **Cuando** la petición pasa por el middleware `CheckRole('ADMINISTRADOR')`,
* **Entonces** el servidor responde `HTTP 403 Forbidden` sin ejecutar la acción.

#### Escenario 2: Alta de usuario con validación de unicidad (`RF-10`)
* **Dado** que el Administrador completa el formulario con `nombre_completo`, `documento_identidad`, `username`, contraseña, `rol` (`ADMINISTRADOR`/`VENDEDOR`) y `local_id`,
* **Cuando** envía `POST /api/v1/usuarios`,
* **Entonces** el sistema valida unicidad de `username` y `documento_identidad`, cifra la clave con Bcrypt (cost 12) y registra `CREATE_USER` en `auditoria`.

#### Escenario 3: Desbloqueo y reseteo exclusivo por Administrador (`RF-13`, `RF-14`, `RF-73`)
* **Dado** una cuenta bloqueada o con olvido de clave,
* **Cuando** el Administrador ejecuta `PATCH /api/v1/usuarios/{id}/desbloquear` o `PATCH /api/v1/usuarios/{id}/reset-password`,
* **Entonces** se restablece `bloqueado = 0, intentos_fallidos = 0` o se actualiza `password_hash` revocando tokens activos, registrando la operación en `auditoria`.

### 3. Desglose Técnico (PHP 8.2 / Laravel — Clean Architecture + CQRS)
* **Dominio:** Enum PHP `RolUsuario` (`ADMINISTRADOR`, `VENDEDOR`), invariante de no auto-desactivación del último Administrador activo.
* **Aplicación:** `CrearUsuarioCommand`, `ActualizarUsuarioCommand`, `DesactivarUsuarioCommand`, `DesbloquearUsuarioCommand`, `ResetPasswordCommand`, `ListarUsuariosQuery`.
* **Infraestructura:** Middleware `CheckRole`, tablas `usuarios`, `locales`, `auditoria`.
* **Presentación:** Endpoints `/api/v1/usuarios/*` y vista `GestionUsuariosView.tsx`.
