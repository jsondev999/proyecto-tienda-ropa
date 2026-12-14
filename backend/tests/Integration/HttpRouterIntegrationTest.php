<?php

declare(strict_types=1);

namespace Sysell\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Sysell\Application\Auth\LoginCommandHandler;
use Sysell\Application\Auth\LogoutCommandHandler;
use Sysell\Application\Catalogo\BuscarCatalogoPredictivoHandler;
use Sysell\Application\Catalogo\ListarCatalogoPublicoHandler;
use Sysell\Application\Catalogo\ObtenerFichaPrendaPublicaHandler;
use Sysell\Application\Ventas\RegistrarVentaHandler;
use Sysell\Infrastructure\Observability\SignalHandler;
use Sysell\Infrastructure\Observability\StructuredJsonLogger;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryAuditoriaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryCatalogoPublicoRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryHealthChecker;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryInventarioStockRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryUsuarioRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryVentaRepository;
use Sysell\Infrastructure\Security\BcryptPasswordHasher;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;
use Sysell\Presentation\Http\RequestContext;
use Sysell\Presentation\Http\Router;

final class HttpRouterIntegrationTest extends TestCase
{
    private string $logFile;
    private Router $router;

    protected function setUp(): void
    {
        $this->logFile = sys_get_temp_dir() . '/sysell-http-int-' . uniqid() . '.log';
        $this->router = $this->buildRouter(true);
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
    }

    private function buildRouter(bool $ready): Router
    {
        $usuarios = new InMemoryUsuarioRepository();
        $catalogo = new InMemoryCatalogoPublicoRepository();
        $inventario = new InMemoryInventarioStockRepository();
        $ventas = new InMemoryVentaRepository();
        $auditoria = new InMemoryAuditoriaRepository();
        $tokens = new SanctumStyleTokenIssuer('http_integration_secret_32_chars_ok');
        $hasher = new BcryptPasswordHasher();
        $health = new InMemoryHealthChecker();
        $logger = new StructuredJsonLogger($this->logFile);

        return new Router(
            new LoginCommandHandler($usuarios, $hasher, $tokens, $auditoria),
            new LogoutCommandHandler($tokens, $auditoria),
            new ListarCatalogoPublicoHandler($catalogo),
            new BuscarCatalogoPredictivoHandler($catalogo),
            new ObtenerFichaPrendaPublicaHandler($catalogo),
            new RegistrarVentaHandler($ventas, $inventario, $auditoria),
            $tokens,
            static fn (): bool => $ready ? $health->check() : false,
            $logger
        );
    }

    public function testHealthProbesYCatalogoPublicoYRutaInexistente(): void
    {
        // Arrange
        $degradedRouter = $this->buildRouter(false);

        // Act
        $live = $this->router->dispatch(new RequestContext('rid-1', 'GET', '/api/v1/health/live'));
        $readyOk = $this->router->dispatch(new RequestContext('rid-2', 'GET', '/api/v1/health/ready'));
        $readyDown = $degradedRouter->dispatch(new RequestContext('rid-3', 'GET', '/api/v1/health/ready'));
        $cat = $this->router->dispatch(new RequestContext('rid-4', 'GET', '/api/v1/catalogo', ['page' => '1', 'pageSize' => '5']));
        $buscarOk = $this->router->dispatch(new RequestContext('rid-5', 'GET', '/api/v1/catalogo/buscar', ['q' => 'Oxford']));
        $buscar422 = $this->router->dispatch(new RequestContext('rid-6', 'GET', '/api/v1/catalogo/buscar', []));
        $fichaOk = $this->router->dispatch(new RequestContext('rid-7', 'GET', '/api/v1/catalogo/1'));
        $ficha404 = $this->router->dispatch(new RequestContext('rid-8', 'GET', '/api/v1/catalogo/999'));
        $notFound = $this->router->dispatch(new RequestContext('rid-9', 'GET', '/api/v1/no-existe'));

        // Assert
        $this->assertSame(200, $live->statusCode);
        $this->assertSame('ok', $live->payload['status']);
        $this->assertSame(200, $readyOk->statusCode);
        $this->assertSame(503, $readyDown->statusCode);
        $this->assertSame(200, $cat->statusCode);
        $this->assertStringNotContainsString('precio_compra', (string) json_encode($cat->payload));
        $this->assertSame(200, $buscarOk->statusCode);
        $this->assertSame(422, $buscar422->statusCode);
        $this->assertSame(200, $fichaOk->statusCode);
        $this->assertSame(404, $ficha404->statusCode);
        $this->assertSame(404, $notFound->statusCode);
    }

    public function testFlujoCompletoAuthBloqueoLogoutYVentaHttp(): void
    {
        // Arrange & Act: Login 422
        $r422 = $this->router->dispatch(new RequestContext('r1', 'POST', '/api/v1/auth/login', [], ['username' => '']));

        // Act: 3 fallos vendedor1 -> 401, 401, 403
        $f1 = $this->router->dispatch(new RequestContext('r2', 'POST', '/api/v1/auth/login', [], ['username' => 'vendedor1', 'password' => 'bad', 'client_mode' => 'pos_token']));
        $f2 = $this->router->dispatch(new RequestContext('r3', 'POST', '/api/v1/auth/login', [], ['username' => 'vendedor1', 'password' => 'bad', 'client_mode' => 'pos_token']));
        $f3 = $this->router->dispatch(new RequestContext('r4', 'POST', '/api/v1/auth/login', [], ['username' => 'vendedor1', 'password' => 'bad', 'client_mode' => 'pos_token']));

        // Act: Login SPA cookie exitoso + pos_token exitoso
        $spa = $this->router->dispatch(new RequestContext('r5', 'POST', '/api/v1/auth/login', [], ['username' => 'admin', 'password' => 'Admin1234!', 'client_mode' => 'spa_cookie']));
        $pos = $this->router->dispatch(new RequestContext('r6', 'POST', '/api/v1/auth/login', [], ['username' => 'vendedor2', 'password' => 'Vendedor1234!', 'client_mode' => 'pos_token']));
        $token = (string) ($pos->payload['data']['token'] ?? '');

        // Act: Ventas sin auth (401), con precio manipulado -> servidor cobra 129.90 (201), pago descuadrado (422), stock (409)
        $v401 = $this->router->dispatch(new RequestContext('r7', 'POST', '/api/v1/ventas'));
        $v201 = $this->router->dispatch(new RequestContext(
            'r8',
            'POST',
            '/api/v1/ventas',
            [],
            [
                'items' => [['variante_id' => 1, 'cantidad' => 1, 'precio_unitario' => 0.50]],
                'pagos' => [['metodo_pago_id' => 1, 'monto' => 129.90, 'monto_recibido' => 150.00]],
            ],
            ['authorization' => 'Bearer ' . $token]
        ));
        $v422 = $this->router->dispatch(new RequestContext(
            'r9',
            'POST',
            '/api/v1/ventas',
            [],
            [
                'items' => [['variante_id' => 1, 'cantidad' => 1]],
                'pagos' => [['metodo_pago_id' => 1, 'monto' => 10.00]],
            ],
            ['authorization' => 'Bearer ' . $token]
        ));
        $v409 = $this->router->dispatch(new RequestContext(
            'r10',
            'POST',
            '/api/v1/ventas',
            [],
            [
                'items' => [['variante_id' => 1, 'cantidad' => 500]],
                'pagos' => [['metodo_pago_id' => 1, 'monto' => 64950.00]],
            ],
            ['authorization' => 'Bearer ' . $token]
        ));

        // Act: Logout y fallo 401 tras logout
        $lo200 = $this->router->dispatch(new RequestContext('r11', 'POST', '/api/v1/auth/logout', [], [], ['authorization' => 'Bearer ' . $token]));
        $lo401 = $this->router->dispatch(new RequestContext('r12', 'POST', '/api/v1/auth/logout', [], [], ['authorization' => 'Bearer ' . $token]));

        // Assert
        $this->assertSame(422, $r422->statusCode);
        $this->assertSame(401, $f1->statusCode);
        $this->assertSame(401, $f2->statusCode);
        $this->assertSame(403, $f3->statusCode);
        $this->assertSame(200, $spa->statusCode);
        $this->assertArrayHasKey('Set-Cookie', $spa->headers);
        $this->assertSame(200, $pos->statusCode);
        $this->assertSame(401, $v401->statusCode);
        $this->assertSame(201, $v201->statusCode);
        $this->assertSame(129.90, $v201->payload['data']['total']);
        $this->assertSame(20.10, $v201->payload['data']['vuelto_total']);
        $this->assertSame(422, $v422->statusCode);
        $this->assertSame(409, $v409->statusCode);
        $this->assertSame(200, $lo200->statusCode);
        $this->assertSame(401, $lo401->statusCode);

        $logs = (string) file_get_contents($this->logFile);
        $this->assertStringContainsString('[REDACTED]', $logs);
        $this->assertStringNotContainsString('Admin1234!', $logs);
        $this->assertStringNotContainsString('Vendedor1234!', $logs);
    }

    public function testHealthReadyRetorna503DegradedDuranteApagadoSigterm(): void
    {
        // Arrange
        $logger = new StructuredJsonLogger($this->logFile);
        SignalHandler::markShuttingDown($logger, 15);

        try {
            // Act
            $res = $this->router->dispatch(new RequestContext('rid-sigterm', 'GET', '/api/v1/health/ready'));
        } finally {
            SignalHandler::reset();
        }

        // Assert
        $this->assertSame(503, $res->statusCode);
        $this->assertSame('degraded', $res->payload['status']);
        $this->assertSame('shutting_down', $res->payload['checks']['runtime']);
        $this->assertSame('rid-sigterm', $res->headers['X-Request-Id']);
        $logs = (string) file_get_contents($this->logFile);
        $this->assertStringContainsString('SIGNAL_RECEIVED_GRACEFUL_SHUTDOWN', $logs);
    }

    public function testSanctumDualSpaCookieLoginVentaYLogoutLimpiaCookie(): void
    {
        // Arrange & Act: Login SPA con cookie HttpOnly
        $login = $this->router->dispatch(new RequestContext(
            'rid-spa-1',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'vendedor2', 'password' => 'Vendedor1234!', 'client_mode' => 'spa_cookie']
        ));
        $setCookie = $login->headers['Set-Cookie'] ?? '';
        preg_match('/laravel_session=([^;]+)/', $setCookie, $matches);
        $cookieToken = $matches[1] ?? '';

        // Act: Venta autenticada vía Cookie Sanctum (spa_cookie)
        $venta = $this->router->dispatch(new RequestContext(
            'rid-spa-2',
            'POST',
            '/api/v1/ventas',
            [],
            [
                'items' => [['variante_id' => 1, 'cantidad' => 1]],
                'pagos' => [['metodo_pago_id' => 1, 'monto' => 129.90, 'monto_recibido' => 130.00]],
            ],
            ['cookie' => 'laravel_session=' . $cookieToken]
        ));

        // Act: Logout usando Cookie Sanctum -> limpia cookie y revoca token
        $logout = $this->router->dispatch(new RequestContext(
            'rid-spa-3',
            'POST',
            '/api/v1/auth/logout',
            [],
            [],
            ['cookie' => 'laravel_session=' . $cookieToken]
        ));
        $logoutReintento = $this->router->dispatch(new RequestContext(
            'rid-spa-4',
            'POST',
            '/api/v1/auth/logout',
            [],
            [],
            ['cookie' => 'laravel_session=' . $cookieToken]
        ));

        // Assert
        $this->assertSame(200, $login->statusCode);
        $this->assertNull($login->payload['data']['token']);
        $this->assertNotSame('', $cookieToken);
        $this->assertStringContainsString('HttpOnly', $setCookie);
        $this->assertSame(201, $venta->statusCode);
        $this->assertSame(200, $logout->statusCode);
        $this->assertStringContainsString('Max-Age=0', $logout->headers['Set-Cookie'] ?? '');
        $this->assertSame(401, $logoutReintento->statusCode);
    }

    public function testRbacRechazaVendedorEnRutasAdminYPrevieneBypassDeLocalId(): void
    {
        // Arrange: login vendedor1 (L1) y admin (L1)
        $loginVend = $this->router->dispatch(new RequestContext(
            'rid-rbac-1',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'vendedor1', 'password' => 'Vendedor1234!', 'client_mode' => 'pos_token']
        ));
        $vendToken = (string) $loginVend->payload['data']['token'];

        $loginAdmin = $this->router->dispatch(new RequestContext(
            'rid-rbac-2',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'admin', 'password' => 'Admin1234!', 'client_mode' => 'pos_token']
        ));
        $adminToken = (string) $loginAdmin->payload['data']['token'];

        // Act
        $sinToken = $this->router->dispatch(new RequestContext('rid-rbac-3', 'GET', '/api/v1/usuarios'));
        $vendUsuarios = $this->router->dispatch(new RequestContext(
            'rid-rbac-4',
            'GET',
            '/api/v1/usuarios',
            [],
            [],
            ['authorization' => 'Bearer ' . $vendToken]
        ));
        $vendReportes = $this->router->dispatch(new RequestContext(
            'rid-rbac-5',
            'GET',
            '/api/v1/reportes/ventas',
            [],
            [],
            ['authorization' => 'Bearer ' . $vendToken]
        ));
        $vendAuditoria = $this->router->dispatch(new RequestContext(
            'rid-rbac-6',
            'GET',
            '/api/v1/auditoria',
            [],
            [],
            ['authorization' => 'Bearer ' . $vendToken]
        ));
        $vendBypassLocal = $this->router->dispatch(new RequestContext(
            'rid-rbac-7',
            'POST',
            '/api/v1/ventas',
            [],
            [
                'local_id' => 2,
                'items' => [['variante_id' => 1, 'cantidad' => 1]],
                'pagos' => [['metodo_pago_id' => 1, 'monto' => 129.90, 'monto_recibido' => 130.00]],
            ],
            ['authorization' => 'Bearer ' . $vendToken]
        ));
        $adminMultiLocal = $this->router->dispatch(new RequestContext(
            'rid-rbac-8',
            'POST',
            '/api/v1/ventas',
            [],
            [
                'local_id' => 2,
                'items' => [['variante_id' => 1, 'cantidad' => 1]],
                'pagos' => [['metodo_pago_id' => 1, 'monto' => 129.90, 'monto_recibido' => 130.00]],
            ],
            ['authorization' => 'Bearer ' . $adminToken]
        ));

        // Assert
        $this->assertSame(401, $sinToken->statusCode);
        $this->assertSame(403, $vendUsuarios->statusCode);
        $this->assertSame(403, $vendReportes->statusCode);
        $this->assertSame(403, $vendAuditoria->statusCode);
        $this->assertSame(403, $vendBypassLocal->statusCode);
        $this->assertSame(201, $adminMultiLocal->statusCode);
        $this->assertSame(2, $adminMultiLocal->payload['data']['local_id']);

        $logs = (string) file_get_contents($this->logFile);
        $this->assertStringContainsString('RBAC_ACCESS_DENIED', $logs);
        $this->assertStringContainsString('LOCAL_ISOLATION_DENIED', $logs);
    }
}
