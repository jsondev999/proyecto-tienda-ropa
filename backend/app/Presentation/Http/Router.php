<?php

declare(strict_types=1);

namespace Sysell\Presentation\Http;

use Closure;
use InvalidArgumentException;
use Sysell\Application\Auth\LoginCommand;
use Sysell\Application\Auth\LoginCommandHandler;
use Sysell\Application\Auth\LogoutCommand;
use Sysell\Application\Auth\LogoutCommandHandler;
use Sysell\Application\Catalogo\BuscarCatalogoPredictivoHandler;
use Sysell\Application\Catalogo\BuscarCatalogoPredictivoQuery;
use Sysell\Application\Catalogo\ListarCatalogoPublicoHandler;
use Sysell\Application\Catalogo\ListarCatalogoPublicoQuery;
use Sysell\Application\Catalogo\ObtenerFichaPrendaPublicaHandler;
use Sysell\Application\Catalogo\ObtenerFichaPrendaPublicaQuery;
use Sysell\Application\Catalogos\GestionCatalogosMaestrosHandler;
use Sysell\Application\Productos\ActualizarProductoCommand;
use Sysell\Application\Productos\ActualizarProductoHandler;
use Sysell\Application\Productos\EliminarProductoProtegidoHandler;
use Sysell\Application\Productos\RegistrarProductoConVariantesCommand;
use Sysell\Application\Productos\RegistrarProductoConVariantesHandler;
use Sysell\Application\Usuarios\GestionUsuariosHandler;
use Sysell\Application\Ventas\RegistrarVentaCommand;
use Sysell\Application\Ventas\RegistrarVentaHandler;
use Sysell\Domain\Auth\CredencialesInvalidasException;
use Sysell\Domain\Auth\CuentaBloqueadaException;
use Sysell\Domain\Auth\TokenIssuerInterface;
use Sysell\Domain\Auth\Usuario;
use Sysell\Domain\Auth\UsuarioDuplicadoException;
use Sysell\Domain\Auth\UsuarioNoEncontradoException;
use Sysell\Domain\Catalogos\CatalogoDuplicadoException;
use Sysell\Domain\Catalogos\CatalogoEnUsoException;
use Sysell\Domain\Catalogos\CatalogoNoEncontradoException;
use Sysell\Domain\Productos\ProductoAdminRepositoryInterface;
use Sysell\Domain\Productos\ProductoConVentasHistoricasException;
use Sysell\Domain\Productos\ProductoDuplicadoException;
use Sysell\Domain\Productos\ProductoNoEncontradoException;
use Sysell\Domain\Productos\VarianteRegistroInput;
use Sysell\Domain\Ventas\ItemVentaInput;
use Sysell\Domain\Ventas\PagoDeclarativoInput;
use Sysell\Domain\Ventas\PagoInconsistenteException;
use Sysell\Domain\Ventas\StockInsuficienteException;
use Sysell\Infrastructure\Observability\SignalHandler;
use Sysell\Infrastructure\Observability\StructuredJsonLogger;
use Sysell\Presentation\Http\Middleware\AuthTokenMiddleware;
use Sysell\Presentation\Http\Middleware\CheckRoleMiddleware;
use Sysell\Presentation\Http\Middleware\ForbiddenException;
use Sysell\Presentation\Http\Middleware\LocalIsolationGuard;
use Sysell\Presentation\Http\Middleware\UnauthenticatedException;

final class Router
{
    private const ADMIN_PREFIXES = [
        '/api/v1/usuarios',
        '/api/v1/reportes',
        '/api/v1/auditoria',
        '/api/v1/inventario/alertas',
        '/api/v1/inventario/ajustes',
    ];

    private readonly AuthTokenMiddleware $authMiddleware;
    private readonly CheckRoleMiddleware $checkRole;
    private readonly LocalIsolationGuard $localGuard;

    /** @param Closure(): bool $readinessCheck */
    public function __construct(
        private readonly LoginCommandHandler $loginHandler,
        private readonly LogoutCommandHandler $logoutHandler,
        private readonly ListarCatalogoPublicoHandler $listarCatalogoHandler,
        private readonly BuscarCatalogoPredictivoHandler $buscarCatalogoHandler,
        private readonly ObtenerFichaPrendaPublicaHandler $fichaCatalogoHandler,
        private readonly RegistrarVentaHandler $registrarVentaHandler,
        private readonly TokenIssuerInterface $tokenIssuer,
        private readonly Closure $readinessCheck,
        private readonly StructuredJsonLogger $logger,
        private readonly ?GestionCatalogosMaestrosHandler $catalogosHandler = null,
        private readonly ?GestionUsuariosHandler $usuariosHandler = null,
        private readonly ?RegistrarProductoConVariantesHandler $registrarProductoHandler = null,
        private readonly ?EliminarProductoProtegidoHandler $eliminarProductoHandler = null,
        private readonly ?ProductoAdminRepositoryInterface $productoAdminRepo = null,
        private readonly ?ActualizarProductoHandler $actualizarProductoHandler = null
    ) {
        $this->authMiddleware = new AuthTokenMiddleware($this->tokenIssuer);
        $this->checkRole = new CheckRoleMiddleware($this->logger);
        $this->localGuard = new LocalIsolationGuard($this->logger);
    }

    public function dispatch(RequestContext $req): JsonResponse
    {
        $rid = $req->requestId;
        $method = $req->method;
        $path = rtrim($req->path, '/') ?: '/';

        if ($method === 'GET' && $path === '/api/v1/health/live') {
            $this->logger->log('INFO', $rid, 'HTTP_HEALTH_LIVE', ['path' => $path]);
            return JsonResponse::health(200, $rid, 'ok', 'skipped');
        }

        if ($method === 'GET' && $path === '/api/v1/health/ready') {
            if (SignalHandler::isShuttingDown()) {
                $this->logger->log('ERROR', $rid, 'HTTP_HEALTH_READY', [
                    'ready' => false,
                    'shutting_down' => true,
                ]);
                return JsonResponse::health(503, $rid, 'degraded', 'skipped', 'shutting_down');
            }

            $ready = ($this->readinessCheck)();
            $this->logger->log($ready ? 'INFO' : 'ERROR', $rid, 'HTTP_HEALTH_READY', ['ready' => $ready]);
            return JsonResponse::health($ready ? 200 : 503, $rid, $ready ? 'ok' : 'degraded', $ready ? 'ok' : 'error');
        }

        if ($method === 'POST' && $path === '/api/v1/auth/login') {
            return $this->handleLogin($req);
        }

        if ($method === 'POST' && $path === '/api/v1/auth/logout') {
            return $this->handleLogout($req);
        }

        if ($method === 'GET' && $path === '/api/v1/catalogo') {
            $page = isset($req->query['page']) ? (int) $req->query['page'] : 1;
            $pageSize = isset($req->query['pageSize']) ? (int) $req->query['pageSize'] : 20;

            $rawMin = isset($req->query['precio_min']) ? trim((string) $req->query['precio_min']) : '';
            $rawMax = isset($req->query['precio_max']) ? trim((string) $req->query['precio_max']) : '';
            if (($rawMin !== '' && !is_numeric($rawMin)) || ($rawMax !== '' && !is_numeric($rawMax))) {
                return JsonResponse::standard(422, $rid, null, 'Rango de precios inválido.', [
                    'precio_rango' => ['Los filtros precio_min y precio_max deben ser numéricos.'],
                ]);
            }

            $precioMin = $rawMin !== '' ? (float) $rawMin : null;
            $precioMax = $rawMax !== '' ? (float) $rawMax : null;

            try {
                $res = $this->listarCatalogoHandler->handle(new ListarCatalogoPublicoQuery(
                    $page,
                    $pageSize,
                    $req->query['categoria'] ?? null,
                    $req->query['talla'] ?? null,
                    $req->query['color'] ?? null,
                    $precioMin,
                    $precioMax
                ));
            } catch (InvalidArgumentException $e) {
                return JsonResponse::standard(422, $rid, null, $e->getMessage(), [
                    'precio_rango' => [$e->getMessage()],
                ]);
            }

            $this->logger->log('INFO', $rid, 'HTTP_CATALOGO_LIST', ['total' => $res['meta']['total']]);
            return JsonResponse::standard(200, $rid, $res['items'], 'Catálogo público obtenido.', null, $res['meta']);
        }

        if ($method === 'GET' && $path === '/api/v1/catalogo/buscar') {
            $q = trim((string) ($req->query['q'] ?? ''));
            if ($q === '') {
                return JsonResponse::standard(422, $rid, null, 'El parámetro de búsqueda q es obligatorio.', ['q' => ['Requerido']]);
            }
            $res = $this->buscarCatalogoHandler->handle(new BuscarCatalogoPredictivoQuery($q));
            return JsonResponse::standard(200, $rid, $res['items'], 'Resultados encontrados.', null, $res['meta']);
        }

        if ($method === 'GET' && preg_match('#^/api/v1/catalogo/(\d+)$#', $path, $matches) === 1) {
            $ficha = $this->fichaCatalogoHandler->handle(new ObtenerFichaPrendaPublicaQuery((int) $matches[1]));
            if ($ficha === null) {
                return JsonResponse::standard(404, $rid, null, 'Prenda no encontrada o inactiva.');
            }
            return JsonResponse::standard(200, $rid, $ficha, 'Ficha pública de prenda.');
        }

        if ($method === 'POST' && $path === '/api/v1/ventas') {
            return $this->handleCrearVenta($req);
        }

        if ($this->catalogosHandler !== null && $method === 'GET' && $path === '/api/v1/locales') {
            return $this->handleListarLocales($req);
        }

        if ($this->catalogosHandler !== null && ($path === '/api/v1/catalogos' || str_starts_with($path, '/api/v1/catalogos/'))) {
            return $this->handleCatalogosMaestros($req, $method, $path);
        }

        if ($this->registrarProductoHandler !== null && ($path === '/api/v1/productos' || str_starts_with($path, '/api/v1/productos/'))) {
            return $this->handleProductosAdmin($req, $method, $path);
        }

        if ($this->isAdminProtectedPath($path)) {
            try {
                $actor = $this->authMiddleware->authenticate($req);
                $this->checkRole->requireAdmin($actor, $rid, $path);
            } catch (UnauthenticatedException $e) {
                return JsonResponse::standard(401, $rid, null, $e->getMessage());
            } catch (ForbiddenException $e) {
                return JsonResponse::standard(403, $rid, null, $e->getMessage());
            }

            if ($this->usuariosHandler !== null && ($path === '/api/v1/usuarios' || str_starts_with($path, '/api/v1/usuarios/'))) {
                return $this->handleUsuarios($req, $actor->usuarioId, $method, $path);
            }
        }

        return JsonResponse::standard(404, $rid, null, 'Recurso no encontrado.');
    }

    private function handleLogin(RequestContext $req): JsonResponse
    {
        $rid = $req->requestId;
        $this->logger->log('INFO', $rid, 'HTTP_AUTH_LOGIN_ATTEMPT', $req->body);

        $username = trim((string) ($req->body['username'] ?? ''));
        $password = (string) ($req->body['password'] ?? '');
        $clientMode = (string) ($req->body['client_mode'] ?? 'pos_token');

        if ($username === '' || $password === '' || !in_array($clientMode, ['spa_cookie', 'pos_token'], true)) {
            return JsonResponse::standard(422, $rid, null, 'Datos de acceso incompletos o inválidos.', [
                'username_or_password' => ['Campos obligatorios: username, password y client_mode.'],
            ]);
        }

        try {
            $res = $this->loginHandler->handle(new LoginCommand($username, $password, $clientMode, $req->ipOrigen));
            $headers = [];
            if ($clientMode === 'spa_cookie' && !empty($res['cookie_token'])) {
                $headers['Set-Cookie'] = sprintf('laravel_session=%s; HttpOnly; SameSite=Lax; Path=/', $res['cookie_token']);
            }
            unset($res['cookie_token']);
            return JsonResponse::standard(200, $rid, $res, 'Acceso concedido.', null, null, $headers);
        } catch (CredencialesInvalidasException $e) {
            return JsonResponse::standard(401, $rid, null, $e->getMessage());
        } catch (CuentaBloqueadaException $e) {
            return JsonResponse::standard(403, $rid, null, $e->getMessage());
        }
    }

    private function handleLogout(RequestContext $req): JsonResponse
    {
        $rid = $req->requestId;
        try {
            $actor = $this->authMiddleware->authenticate($req);
        } catch (UnauthenticatedException $e) {
            return JsonResponse::standard(401, $rid, null, $e->getMessage());
        }

        $this->logoutHandler->handle(new LogoutCommand($actor->token, $actor->usuarioId, $req->ipOrigen));
        $headers = [];
        if ($actor->authSource === 'cookie') {
            $headers['Set-Cookie'] = 'laravel_session=; HttpOnly; SameSite=Lax; Path=/; Max-Age=0';
        }
        return JsonResponse::standard(200, $rid, null, 'Sesión cerrada y token revocado.', null, null, $headers);
    }

    private function handleCrearVenta(RequestContext $req): JsonResponse
    {
        $rid = $req->requestId;
        try {
            $actor = $this->authMiddleware->authenticate($req);
            $this->checkRole->requireRoles($actor, [Usuario::ROL_ADMINISTRADOR, Usuario::ROL_VENDEDOR], $rid, $req->path);
            $requestedLocalId = isset($req->body['local_id']) && $req->body['local_id'] !== null
                ? (int) $req->body['local_id']
                : null;
            $localId = $this->localGuard->resolveEffectiveLocalId($actor, $requestedLocalId, $rid, $req->path);
        } catch (UnauthenticatedException $e) {
            return JsonResponse::standard(401, $rid, null, $e->getMessage());
        } catch (ForbiddenException $e) {
            return JsonResponse::standard(403, $rid, null, $e->getMessage());
        }

        $itemsRaw = $req->body['items'] ?? [];
        $pagosRaw = $req->body['pagos'] ?? [];
        if (!is_array($itemsRaw) || !is_array($pagosRaw)) {
            return JsonResponse::standard(422, $rid, null, 'Formato inválido de ítems o pagos.');
        }

        $items = [];
        foreach ($itemsRaw as $item) {
            if (!is_array($item) || !isset($item['variante_id'], $item['cantidad'])) {
                return JsonResponse::standard(422, $rid, null, 'Cada ítem debe incluir variante_id y cantidad.');
            }
            $items[] = new ItemVentaInput((int) $item['variante_id'], (int) $item['cantidad']);
        }

        $pagos = [];
        foreach ($pagosRaw as $pago) {
            if (!is_array($pago) || !isset($pago['metodo_pago_id'], $pago['monto'])) {
                return JsonResponse::standard(422, $rid, null, 'Cada pago declarativo debe incluir metodo_pago_id y monto.');
            }
            $pagos[] = new PagoDeclarativoInput(
                (int) $pago['metodo_pago_id'],
                (float) $pago['monto'],
                isset($pago['monto_recibido']) ? (float) $pago['monto_recibido'] : null,
                isset($pago['referencia']) ? (string) $pago['referencia'] : null
            );
        }

        $clientUuid = isset($req->body['client_uuid']) && $req->body['client_uuid'] !== null
            ? (string) $req->body['client_uuid']
            : null;
        $descuento = (float) ($req->body['descuento'] ?? 0.0);
        $usuarioId = $actor->usuarioId;

        $this->logger->log('INFO', $rid, 'HTTP_VENTA_CREATE', [
            'usuario_id' => $usuarioId,
            'local_id' => $localId,
            'authorization' => $req->header('authorization'),
        ]);

        try {
            $venta = $this->registrarVentaHandler->handle(new RegistrarVentaCommand(
                $localId,
                $usuarioId,
                $clientUuid,
                $descuento,
                $items,
                $pagos,
                $req->ipOrigen
            ));
            return JsonResponse::standard(201, $rid, $venta->toArray(), 'Venta registrada con ticket interno.');
        } catch (StockInsuficienteException $e) {
            return JsonResponse::standard(409, $rid, null, $e->getMessage());
        } catch (PagoInconsistenteException | InvalidArgumentException $e) {
            return JsonResponse::standard(422, $rid, null, $e->getMessage());
        }
    }

    private function handleListarLocales(RequestContext $req): JsonResponse
    {
        $rid = $req->requestId;
        try {
            $actor = $this->authMiddleware->authenticate($req);
            $this->checkRole->requireRoles($actor, [Usuario::ROL_ADMINISTRADOR, Usuario::ROL_VENDEDOR], $rid, $req->path);
        } catch (UnauthenticatedException $e) {
            return JsonResponse::standard(401, $rid, null, $e->getMessage());
        } catch (ForbiddenException $e) {
            return JsonResponse::standard(403, $rid, null, $e->getMessage());
        }

        $locales = $this->catalogosHandler?->listarLocales() ?? [];
        return JsonResponse::standard(200, $rid, $locales, 'Locales activos listados.');
    }

    private function handleCatalogosMaestros(RequestContext $req, string $method, string $path): JsonResponse
    {
        $rid = $req->requestId;
        if ($this->catalogosHandler === null) {
            return JsonResponse::standard(404, $rid, null, 'Módulo de catálogos no habilitado.');
        }

        try {
            $actor = $this->authMiddleware->authenticate($req);
            if ($method === 'GET') {
                $this->checkRole->requireRoles($actor, [Usuario::ROL_ADMINISTRADOR, Usuario::ROL_VENDEDOR], $rid, $path);
            } else {
                $this->checkRole->requireAdmin($actor, $rid, $path);
            }
        } catch (UnauthenticatedException $e) {
            return JsonResponse::standard(401, $rid, null, $e->getMessage());
        } catch (ForbiddenException $e) {
            return JsonResponse::standard(403, $rid, null, $e->getMessage());
        }

        try {
            if ($method === 'GET' && preg_match('#^/api/v1/catalogos/([a-z-]+)$#', $path, $m) === 1) {
                $soloActivos = filter_var($req->query['solo_activos'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
                $items = $this->catalogosHandler->listar($m[1], $soloActivos);
                return JsonResponse::standard(200, $rid, $items, 'Catálogo maestro obtenido.');
            }

            if ($method === 'POST' && preg_match('#^/api/v1/catalogos/([a-z-]+)$#', $path, $m) === 1) {
                $creado = $this->catalogosHandler->crear($m[1], $req->body, $actor->usuarioId, $req->ipOrigen);
                return JsonResponse::standard(201, $rid, $creado, 'Elemento de catálogo creado.');
            }

            if ($method === 'PUT' && preg_match('#^/api/v1/catalogos/([a-z-]+)/(\d+)$#', $path, $m) === 1) {
                $actualizado = $this->catalogosHandler->actualizar($m[1], (int) $m[2], $req->body, $actor->usuarioId, $req->ipOrigen);
                return JsonResponse::standard(200, $rid, $actualizado, 'Elemento de catálogo actualizado.');
            }

            if ($method === 'DELETE' && preg_match('#^/api/v1/catalogos/([a-z-]+)/(\d+)$#', $path, $m) === 1) {
                $this->catalogosHandler->eliminar($m[1], (int) $m[2], $actor->usuarioId, $req->ipOrigen);
                return JsonResponse::standard(200, $rid, null, 'Elemento de catálogo eliminado.');
            }
        } catch (CatalogoNoEncontradoException $e) {
            return JsonResponse::standard(404, $rid, null, $e->getMessage());
        } catch (CatalogoDuplicadoException | CatalogoEnUsoException $e) {
            return JsonResponse::standard(409, $rid, null, $e->getMessage());
        } catch (InvalidArgumentException $e) {
            return JsonResponse::standard(422, $rid, null, $e->getMessage());
        }

        return JsonResponse::standard(404, $rid, null, 'Recurso de catálogo no encontrado.');
    }

    private function handleUsuarios(RequestContext $req, int $actorId, string $method, string $path): JsonResponse
    {
        $rid = $req->requestId;
        if ($this->usuariosHandler === null) {
            return JsonResponse::standard(404, $rid, null, 'Módulo de usuarios no habilitado.');
        }

        try {
            if ($method === 'GET' && $path === '/api/v1/usuarios') {
                $page = isset($req->query['page']) ? (int) $req->query['page'] : 1;
                $pageSize = isset($req->query['pageSize']) ? (int) $req->query['pageSize'] : 20;
                $rol = isset($req->query['rol']) && $req->query['rol'] !== '' ? (string) $req->query['rol'] : null;
                $activo = isset($req->query['activo']) && $req->query['activo'] !== ''
                    ? filter_var($req->query['activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                    : null;
                $localId = isset($req->query['local_id']) && $req->query['local_id'] !== ''
                    ? (int) $req->query['local_id']
                    : null;
                $res = $this->usuariosHandler->listar($page, $pageSize, $rol, $activo, $localId);
                return JsonResponse::standard(200, $rid, $res['items'], 'Usuarios listados.', null, $res['meta']);
            }

            if ($method === 'POST' && $path === '/api/v1/usuarios') {
                $creado = $this->usuariosHandler->crear(
                    (string) ($req->body['nombre_completo'] ?? ''),
                    (string) ($req->body['documento_identidad'] ?? ''),
                    (string) ($req->body['username'] ?? ''),
                    (string) ($req->body['password'] ?? ''),
                    (string) ($req->body['rol'] ?? ''),
                    isset($req->body['local_id']) && $req->body['local_id'] !== null ? (int) $req->body['local_id'] : null,
                    $actorId,
                    $req->ipOrigen
                );
                return JsonResponse::standard(201, $rid, $creado, 'Usuario creado correctamente.');
            }

            if ($method === 'PUT' && preg_match('#^/api/v1/usuarios/(\d+)$#', $path, $m) === 1) {
                $actualizado = $this->usuariosHandler->actualizar(
                    (int) $m[1],
                    (string) ($req->body['nombre_completo'] ?? ''),
                    isset($req->body['local_id']) && $req->body['local_id'] !== null ? (int) $req->body['local_id'] : null,
                    (string) ($req->body['rol'] ?? ''),
                    $actorId,
                    $req->ipOrigen
                );
                return JsonResponse::standard(200, $rid, $actualizado, 'Usuario actualizado correctamente.');
            }

            if ($method === 'PATCH' && preg_match('#^/api/v1/usuarios/(\d+)/desactivar$#', $path, $m) === 1) {
                $motivo = isset($req->body['motivo']) ? (string) $req->body['motivo'] : null;
                $res = $this->usuariosHandler->desactivar((int) $m[1], $motivo, $actorId, $req->ipOrigen);
                return JsonResponse::standard(200, $rid, $res, 'Usuario desactivado y tokens revocados.');
            }

            if ($method === 'PATCH' && preg_match('#^/api/v1/usuarios/(\d+)/desbloquear$#', $path, $m) === 1) {
                $motivo = isset($req->body['motivo']) ? (string) $req->body['motivo'] : null;
                $res = $this->usuariosHandler->desbloquear((int) $m[1], $motivo, $actorId, $req->ipOrigen);
                return JsonResponse::standard(200, $rid, $res, 'Cuenta desbloqueada.');
            }

            if ($method === 'PATCH' && preg_match('#^/api/v1/usuarios/(\d+)/reset-password$#', $path, $m) === 1) {
                $res = $this->usuariosHandler->resetearPassword(
                    (int) $m[1],
                    (string) ($req->body['new_password'] ?? ''),
                    $actorId,
                    $req->ipOrigen
                );
                return JsonResponse::standard(200, $rid, $res, 'Contraseña actualizada y tokens revocados.');
            }
        } catch (UsuarioNoEncontradoException $e) {
            return JsonResponse::standard(404, $rid, null, $e->getMessage());
        } catch (UsuarioDuplicadoException | InvalidArgumentException $e) {
            return JsonResponse::standard(422, $rid, null, $e->getMessage());
        }

        return JsonResponse::standard(404, $rid, null, 'Recurso no encontrado.');
    }

    private function handleProductosAdmin(RequestContext $req, string $method, string $path): JsonResponse
    {
        $rid = $req->requestId;
        if ($this->registrarProductoHandler === null || $this->eliminarProductoHandler === null || $this->productoAdminRepo === null) {
            return JsonResponse::standard(404, $rid, null, 'Módulo de productos no habilitado.');
        }

        try {
            $actor = $this->authMiddleware->authenticate($req);
            if ($method === 'GET') {
                $this->checkRole->requireRoles($actor, [Usuario::ROL_ADMINISTRADOR, Usuario::ROL_VENDEDOR], $rid, $path);
            } else {
                $this->checkRole->requireAdmin($actor, $rid, $path);
            }
        } catch (UnauthenticatedException $e) {
            return JsonResponse::standard(401, $rid, null, $e->getMessage());
        } catch (ForbiddenException $e) {
            return JsonResponse::standard(403, $rid, null, $e->getMessage());
        }

        try {
            if ($method === 'GET' && $path === '/api/v1/productos') {
                $page = isset($req->query['page']) ? (int) $req->query['page'] : 1;
                $pageSize = isset($req->query['pageSize']) ? (int) $req->query['pageSize'] : 20;
                $precioMin = isset($req->query['precio_min']) && $req->query['precio_min'] !== '' ? (float) $req->query['precio_min'] : null;
                $precioMax = isset($req->query['precio_max']) && $req->query['precio_max'] !== '' ? (float) $req->query['precio_max'] : null;
                $res = $this->productoAdminRepo->listar($page, $pageSize, $precioMin, $precioMax);
                return JsonResponse::standard(200, $rid, $res['items'], 'Catálogo administrativo obtenido.', null, $res['meta']);
            }

            if ($method === 'POST' && $path === '/api/v1/productos') {
                $imagenesRaw = $req->body['imagenes'] ?? [];
                $variantesRaw = $req->body['variantes'] ?? [];
                if (!is_array($imagenesRaw) || !is_array($variantesRaw)) {
                    return JsonResponse::standard(422, $rid, null, 'Formato inválido de imágenes o variantes.');
                }

                $variantes = [];
                foreach ($variantesRaw as $v) {
                    if (!is_array($v) || !isset($v['talla_id'], $v['color_id'])) {
                        return JsonResponse::standard(422, $rid, null, 'Cada variante requiere talla_id y color_id.');
                    }
                    $variantes[] = new VarianteRegistroInput(
                        (int) $v['talla_id'],
                        (int) $v['color_id'],
                        isset($v['sku']) && $v['sku'] !== null ? (string) $v['sku'] : null,
                        isset($v['codigo_barras']) && $v['codigo_barras'] !== null ? (string) $v['codigo_barras'] : null,
                        (int) ($v['stock_inicial_l1'] ?? 0),
                        (int) ($v['stock_inicial_l2'] ?? 0)
                    );
                }

                $creado = $this->registrarProductoHandler->handle(new RegistrarProductoConVariantesCommand(
                    (int) ($req->body['categoria_id'] ?? 0),
                    (int) ($req->body['marca_id'] ?? 0),
                    (string) ($req->body['codigo_modelo'] ?? ''),
                    (string) ($req->body['nombre'] ?? ''),
                    isset($req->body['descripcion']) && $req->body['descripcion'] !== null ? (string) $req->body['descripcion'] : null,
                    (float) ($req->body['precio_compra'] ?? 0.0),
                    (float) ($req->body['precio_venta'] ?? 0.0),
                    array_map('strval', $imagenesRaw),
                    $variantes,
                    $actor->usuarioId,
                    $req->ipOrigen
                ));

                return JsonResponse::standard(201, $rid, $creado, 'Prenda registrada atómicamente con variantes y stock.');
            }

            if ($method === 'PUT' && preg_match('#^/api/v1/productos/(\d+)$#', $path, $m) === 1) {
                if ($this->actualizarProductoHandler === null) {
                    return JsonResponse::standard(404, $rid, null, 'Actualización de productos no habilitada.');
                }

                if (!isset($req->body['precio_compra'], $req->body['precio_venta'])
                    || !is_numeric($req->body['precio_compra'])
                    || !is_numeric($req->body['precio_venta'])) {
                    return JsonResponse::standard(422, $rid, null, 'Los campos precio_compra y precio_venta deben ser numéricos.');
                }

                $activo = null;
                if (array_key_exists('activo', $req->body) && $req->body['activo'] !== null) {
                    $activo = filter_var($req->body['activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    if ($activo === null) {
                        return JsonResponse::standard(422, $rid, null, 'El campo activo debe ser booleano.');
                    }
                }

                $descripcion = array_key_exists('descripcion', $req->body) && $req->body['descripcion'] !== null
                    ? (string) $req->body['descripcion']
                    : null;

                $actualizado = $this->actualizarProductoHandler->handle(new ActualizarProductoCommand(
                    (int) $m[1],
                    (string) ($req->body['nombre'] ?? ''),
                    $descripcion,
                    (float) $req->body['precio_compra'],
                    (float) $req->body['precio_venta'],
                    $activo,
                    $actor->usuarioId,
                    $req->ipOrigen
                ));

                return JsonResponse::standard(200, $rid, $actualizado, 'Prenda actualizada correctamente.');
            }

            if ($method === 'DELETE' && preg_match('#^/api/v1/productos/(\d+)$#', $path, $m) === 1) {
                $forzarFisico = filter_var($req->query['forzar_fisico'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
                $res = $this->eliminarProductoHandler->handle((int) $m[1], $forzarFisico, $actor->usuarioId, $req->ipOrigen);
                return JsonResponse::standard(200, $rid, $res, 'Baja procesada conforme a RF-17.');
            }
        } catch (ProductoNoEncontradoException $e) {
            return JsonResponse::standard(404, $rid, null, $e->getMessage());
        } catch (ProductoDuplicadoException | ProductoConVentasHistoricasException $e) {
            return JsonResponse::standard(409, $rid, null, $e->getMessage());
        } catch (InvalidArgumentException $e) {
            return JsonResponse::standard(422, $rid, null, $e->getMessage());
        }

        return JsonResponse::standard(404, $rid, null, 'Recurso de producto no encontrado.');
    }

    private function isAdminProtectedPath(string $path): bool
    {
        foreach (self::ADMIN_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }
        return false;
    }
}
