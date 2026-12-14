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
use Sysell\Application\Ventas\RegistrarVentaCommand;
use Sysell\Application\Ventas\RegistrarVentaHandler;
use Sysell\Domain\Auth\CredencialesInvalidasException;
use Sysell\Domain\Auth\CuentaBloqueadaException;
use Sysell\Domain\Auth\TokenIssuerInterface;
use Sysell\Domain\Ventas\ItemVentaInput;
use Sysell\Domain\Ventas\PagoDeclarativoInput;
use Sysell\Domain\Ventas\PagoInconsistenteException;
use Sysell\Domain\Ventas\StockInsuficienteException;
use Sysell\Infrastructure\Observability\SignalHandler;
use Sysell\Infrastructure\Observability\StructuredJsonLogger;

final class Router
{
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
        private readonly StructuredJsonLogger $logger
    ) {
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
            $res = $this->listarCatalogoHandler->handle(new ListarCatalogoPublicoQuery(
                $page,
                $pageSize,
                $req->query['categoria'] ?? null,
                $req->query['talla'] ?? null,
                $req->query['color'] ?? null
            ));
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
        $auth = $this->extractAuthToken($req);
        $claims = $auth !== null ? $this->tokenIssuer->verificar($auth['token']) : null;
        if ($auth === null || $claims === null) {
            return JsonResponse::standard(401, $rid, null, 'No autenticado.');
        }

        $this->logoutHandler->handle(new LogoutCommand($auth['token'], (int) $claims['sub'], $req->ipOrigen));
        $headers = [];
        if ($auth['source'] === 'cookie') {
            $headers['Set-Cookie'] = 'laravel_session=; HttpOnly; SameSite=Lax; Path=/; Max-Age=0';
        }
        return JsonResponse::standard(200, $rid, null, 'Sesión cerrada y token revocado.', null, null, $headers);
    }

    private function handleCrearVenta(RequestContext $req): JsonResponse
    {
        $rid = $req->requestId;
        $auth = $this->extractAuthToken($req);
        $claims = $auth !== null ? $this->tokenIssuer->verificar($auth['token']) : null;
        if ($claims === null) {
            return JsonResponse::standard(401, $rid, null, 'Token inválido o ausente.');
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
        $localId = (int) ($claims['local_id'] ?? 1);
        $usuarioId = (int) $claims['sub'];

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

    /**
     * Extrae el token Sanctum desde Authorization: Bearer o Cookie laravel_session.
     *
     * @return array{token: string, source: 'bearer'|'cookie'}|null
     */
    private function extractAuthToken(RequestContext $req): ?array
    {
        $auth = $req->header('authorization');
        if ($auth !== null && preg_match('/^Bearer\s+(.+)$/i', trim($auth), $m) === 1) {
            return ['token' => trim($m[1]), 'source' => 'bearer'];
        }

        $cookieHeader = $req->header('cookie');
        if ($cookieHeader !== null && preg_match('/(?:^|;\s*)laravel_session=([^;]+)/', $cookieHeader, $m) === 1) {
            $cookieToken = urldecode(trim($m[1]));
            if ($cookieToken !== '') {
                return ['token' => $cookieToken, 'source' => 'cookie'];
            }
        }

        return null;
    }
}
