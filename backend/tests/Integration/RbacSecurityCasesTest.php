<?php

declare(strict_types=1);

namespace Sysell\Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;
use Sysell\Application\Auth\LoginCommandHandler;
use Sysell\Application\Auth\LogoutCommandHandler;
use Sysell\Application\Catalogo\BuscarCatalogoPredictivoHandler;
use Sysell\Application\Catalogo\ListarCatalogoPublicoHandler;
use Sysell\Application\Catalogo\ObtenerFichaPrendaPublicaHandler;
use Sysell\Application\Catalogos\GestionCatalogosMaestrosHandler;
use Sysell\Application\Usuarios\GestionUsuariosHandler;
use Sysell\Application\Ventas\RegistrarVentaHandler;
use Sysell\Infrastructure\Observability\StructuredJsonLogger;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryCatalogoPublicoRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryHealthChecker;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryInventarioStockRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryVentaRepository;
use Sysell\Infrastructure\Persistence\PdoAuditoriaRepository;
use Sysell\Infrastructure\Persistence\PdoCategoriaRepository;
use Sysell\Infrastructure\Persistence\PdoColorRepository;
use Sysell\Infrastructure\Persistence\PdoLocalRepository;
use Sysell\Infrastructure\Persistence\PdoMarcaRepository;
use Sysell\Infrastructure\Persistence\PdoMetodoPagoRepository;
use Sysell\Infrastructure\Persistence\PdoTallaRepository;
use Sysell\Infrastructure\Persistence\PdoUsuarioRepository;
use Sysell\Infrastructure\Persistence\SqliteSmokeBootstrapper;
use Sysell\Infrastructure\Security\BcryptPasswordHasher;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;
use Sysell\Presentation\Http\RequestContext;
use Sysell\Presentation\Http\Router;

/**
 * Suite de seguridad RBAC y casos IEEE 829 (TSK-02.4): CP-07, CP-08, CP-10..14 y CP-73.
 */
final class RbacSecurityCasesTest extends TestCase
{
    private PDO $pdo;
    private PdoUsuarioRepository $usuarios;
    private BcryptPasswordHasher $hasher;
    private Router $router;
    private string $logFile;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        SqliteSmokeBootstrapper::boot($this->pdo);

        $this->logFile = sys_get_temp_dir() . '/sysell-rbac-sec-' . uniqid() . '.log';
        $this->usuarios = new PdoUsuarioRepository($this->pdo);
        $this->hasher = new BcryptPasswordHasher();
        $auditoria = new PdoAuditoriaRepository($this->pdo);
        $tokens = new SanctumStyleTokenIssuer('rbac_security_suite_secret_32_chars');
        $catalogo = new InMemoryCatalogoPublicoRepository();
        $inventario = new InMemoryInventarioStockRepository();
        $ventas = new InMemoryVentaRepository();
        $health = new InMemoryHealthChecker();
        $logger = new StructuredJsonLogger($this->logFile);

        $catalogosHandler = new GestionCatalogosMaestrosHandler(
            new PdoCategoriaRepository($this->pdo),
            new PdoMarcaRepository($this->pdo),
            new PdoTallaRepository($this->pdo),
            new PdoColorRepository($this->pdo),
            new PdoMetodoPagoRepository($this->pdo),
            new PdoLocalRepository($this->pdo),
            $auditoria
        );

        $usuariosHandler = new GestionUsuariosHandler(
            $this->usuarios,
            $this->hasher,
            $tokens,
            $auditoria
        );

        $this->router = new Router(
            new LoginCommandHandler($this->usuarios, $this->hasher, $tokens, $auditoria),
            new LogoutCommandHandler($tokens, $auditoria),
            new ListarCatalogoPublicoHandler($catalogo),
            new BuscarCatalogoPredictivoHandler($catalogo),
            new ObtenerFichaPrendaPublicaHandler($catalogo),
            new RegistrarVentaHandler($ventas, $inventario, $auditoria),
            $tokens,
            static fn (): bool => $health->check(),
            $logger,
            $catalogosHandler,
            $usuariosHandler
        );
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
    }

    private function loginToken(string $username, string $password): string
    {
        $res = $this->router->dispatch(new RequestContext(
            'login-' . $username,
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => $username, 'password' => $password, 'client_mode' => 'pos_token']
        ));
        $this->assertSame(200, $res->statusCode);
        return (string) $res->payload['data']['token'];
    }

    public function testCp07AccesoPermitidoPorRolAdminYVendedor(): void
    {
        // Arrange
        $adminToken = $this->loginToken('admin', 'Admin1234!');
        $vendToken = $this->loginToken('vendedor1', 'Vendedor1234!');

        // Act: Administrador opera usuarios, catálogos y ventas en L1 y L2
        $adminUsers = $this->router->dispatch(new RequestContext('cp07-1', 'GET', '/api/v1/usuarios', [], [], ['authorization' => 'Bearer ' . $adminToken]));
        $adminCat = $this->router->dispatch(new RequestContext('cp07-2', 'POST', '/api/v1/catalogos/marcas', [], ['nombre' => 'Sastrería Lima'], ['authorization' => 'Bearer ' . $adminToken]));
        $adminVentaL2 = $this->router->dispatch(new RequestContext(
            'cp07-3',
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

        // Act: Vendedor consulta locales, catálogos en lectura y vende en su local asignado (L1)
        $vendLocales = $this->router->dispatch(new RequestContext('cp07-4', 'GET', '/api/v1/locales', [], [], ['authorization' => 'Bearer ' . $vendToken]));
        $vendCatalogo = $this->router->dispatch(new RequestContext('cp07-5', 'GET', '/api/v1/catalogos/categorias', [], [], ['authorization' => 'Bearer ' . $vendToken]));
        $vendVentaL1 = $this->router->dispatch(new RequestContext(
            'cp07-6',
            'POST',
            '/api/v1/ventas',
            [],
            [
                'items' => [['variante_id' => 1, 'cantidad' => 1]],
                'pagos' => [['metodo_pago_id' => 1, 'monto' => 129.90, 'monto_recibido' => 130.00]],
            ],
            ['authorization' => 'Bearer ' . $vendToken]
        ));

        // Assert
        $this->assertSame(200, $adminUsers->statusCode);
        $this->assertSame(201, $adminCat->statusCode);
        $this->assertSame(201, $adminVentaL2->statusCode);
        $this->assertSame(2, $adminVentaL2->payload['data']['local_id']);
        $this->assertSame(200, $vendLocales->statusCode);
        $this->assertSame(200, $vendCatalogo->statusCode);
        $this->assertSame(201, $vendVentaL1->statusCode);
        $this->assertSame(1, $vendVentaL1->payload['data']['local_id']);
    }

    public function testCp08RechazaBypassRbacYAislamientoLocalConHttp403(): void
    {
        // Arrange
        $vendToken = $this->loginToken('vendedor1', 'Vendedor1234!');

        // Act: intentos de escalamiento RBAC desde VENDEDOR
        $rutasAdmin = [
            ['GET', '/api/v1/usuarios', []],
            ['POST', '/api/v1/usuarios', ['nombre_completo' => 'Bypass', 'documento_identidad' => '79990001', 'username' => 'bypass1', 'password' => 'Clave1234!', 'rol' => 'ADMINISTRADOR']],
            ['PUT', '/api/v1/usuarios/1', ['nombre_completo' => 'Hacked', 'rol' => 'ADMINISTRADOR']],
            ['PATCH', '/api/v1/usuarios/1/desactivar', []],
            ['PATCH', '/api/v1/usuarios/1/desbloquear', []],
            ['PATCH', '/api/v1/usuarios/1/reset-password', ['new_password' => 'Hack1234!']],
            ['GET', '/api/v1/reportes/ventas', []],
            ['GET', '/api/v1/auditoria', []],
            ['GET', '/api/v1/inventario/alertas', []],
            ['POST', '/api/v1/inventario/ajustes', []],
            ['POST', '/api/v1/catalogos/categorias', ['nombre' => 'Intruso']],
            ['PUT', '/api/v1/catalogos/categorias/1', ['nombre' => 'Intruso']],
            ['DELETE', '/api/v1/catalogos/categorias/1', []],
        ];

        foreach ($rutasAdmin as $idx => [$method, $path, $body]) {
            $res = $this->router->dispatch(new RequestContext(
                'cp08-adm-' . $idx,
                $method,
                $path,
                [],
                $body,
                ['authorization' => 'Bearer ' . $vendToken]
            ));
            $this->assertSame(403, $res->statusCode, "Debió rechazar con 403 {$method} {$path}");
        }

        // Act: Vendedor L1 intenta forzar local_id = 2 en venta
        $bypassLocal = $this->router->dispatch(new RequestContext(
            'cp08-loc',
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

        // Act: token ausente o manipulado -> 401
        $sinAuth = $this->router->dispatch(new RequestContext('cp08-401a', 'GET', '/api/v1/usuarios'));
        $tokenManipulado = $this->router->dispatch(new RequestContext(
            'cp08-401b',
            'GET',
            '/api/v1/usuarios',
            [],
            [],
            ['authorization' => 'Bearer ' . $vendToken . 'tamper']
        ));

        // Assert
        $this->assertSame(403, $bypassLocal->statusCode);
        $this->assertSame(401, $sinAuth->statusCode);
        $this->assertSame(401, $tokenManipulado->statusCode);

        $logs = (string) file_get_contents($this->logFile);
        $this->assertStringContainsString('RBAC_ACCESS_DENIED', $logs);
        $this->assertStringContainsString('LOCAL_ISOLATION_DENIED', $logs);
        $this->assertStringNotContainsString('Vendedor1234!', $logs);
        $this->assertStringNotContainsString($vendToken, $logs);
    }

    public function testCp10AltaUsuarioValidaUnicidadYHashBcryptCost12(): void
    {
        // Arrange
        $adminToken = $this->loginToken('admin', 'Admin1234!');

        // Act: alta válida
        $ok = $this->router->dispatch(new RequestContext(
            'cp10-1',
            'POST',
            '/api/v1/usuarios',
            [],
            [
                'local_id' => 2,
                'nombre_completo' => 'Marco Huamán',
                'documento_identidad' => '74112233',
                'username' => 'mhuaman',
                'password' => 'MarcoClave123!',
                'rol' => 'VENDEDOR',
            ],
            ['authorization' => 'Bearer ' . $adminToken]
        ));

        // Act: duplicado por username y duplicado por documento_identidad
        $dupUser = $this->router->dispatch(new RequestContext(
            'cp10-2',
            'POST',
            '/api/v1/usuarios',
            [],
            [
                'nombre_completo' => 'Otro',
                'documento_identidad' => '74112299',
                'username' => 'mhuaman',
                'password' => 'MarcoClave123!',
                'rol' => 'VENDEDOR',
            ],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $dupDoc = $this->router->dispatch(new RequestContext(
            'cp10-3',
            'POST',
            '/api/v1/usuarios',
            [],
            [
                'nombre_completo' => 'Otro',
                'documento_identidad' => '74112233',
                'username' => 'mhuaman2',
                'password' => 'MarcoClave123!',
                'rol' => 'VENDEDOR',
            ],
            ['authorization' => 'Bearer ' . $adminToken]
        ));

        $guardado = $this->usuarios->buscarPorUsername('mhuaman');

        // Assert
        $this->assertSame(201, $ok->statusCode);
        $this->assertArrayNotHasKey('password_hash', $ok->payload['data']);
        $this->assertSame(422, $dupUser->statusCode);
        $this->assertSame(422, $dupDoc->statusCode);
        $this->assertNotNull($guardado);
        $this->assertSame(12, password_get_info($guardado->passwordHash())['options']['cost'] ?? null);
    }

    public function testCp11ListadoPaginadoYFiltradoSinPasswordHash(): void
    {
        // Arrange
        $adminToken = $this->loginToken('admin', 'Admin1234!');

        // Act
        $res = $this->router->dispatch(new RequestContext(
            'cp11-1',
            'GET',
            '/api/v1/usuarios',
            ['rol' => 'VENDEDOR', 'activo' => 'true', 'local_id' => '1', 'page' => '1', 'pageSize' => '10'],
            [],
            ['authorization' => 'Bearer ' . $adminToken]
        ));

        // Assert
        $this->assertSame(200, $res->statusCode);
        $this->assertCount(1, $res->payload['data']);
        $this->assertSame('vendedor1', $res->payload['data'][0]['username']);
        $this->assertArrayNotHasKey('password_hash', $res->payload['data'][0]);
        $this->assertSame(1, $res->payload['meta']['total']);
    }

    public function testCp12ActualizacionPerfilRolYLocal(): void
    {
        // Arrange
        $adminToken = $this->loginToken('admin', 'Admin1234!');

        // Act
        $updOk = $this->router->dispatch(new RequestContext(
            'cp12-1',
            'PUT',
            '/api/v1/usuarios/3',
            [],
            ['nombre_completo' => 'Vendedor Mall Promovido', 'local_id' => 1, 'rol' => 'ADMINISTRADOR'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $upd404 = $this->router->dispatch(new RequestContext(
            'cp12-2',
            'PUT',
            '/api/v1/usuarios/999',
            [],
            ['nombre_completo' => 'Nadie', 'rol' => 'VENDEDOR'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));

        // Assert
        $this->assertSame(200, $updOk->statusCode);
        $this->assertSame('Vendedor Mall Promovido', $updOk->payload['data']['nombre_completo']);
        $this->assertSame(1, $updOk->payload['data']['local_id']);
        $this->assertSame('ADMINISTRADOR', $updOk->payload['data']['rol']);
        $this->assertSame(404, $upd404->statusCode);
    }

    public function testCp13DesactivacionLogicaRevocaTokensEImpideLogin(): void
    {
        // Arrange
        $adminToken = $this->loginToken('admin', 'Admin1234!');
        $vendToken = $this->loginToken('vendedor2', 'Vendedor1234!');

        // Act: desactivar vendedor2 (id = 3)
        $desact = $this->router->dispatch(new RequestContext(
            'cp13-1',
            'PATCH',
            '/api/v1/usuarios/3/desactivar',
            [],
            ['motivo' => 'Cese laboral'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));

        // Token previo revocado inmediatamente -> 401
        $usoTokenPrevio = $this->router->dispatch(new RequestContext(
            'cp13-2',
            'GET',
            '/api/v1/locales',
            [],
            [],
            ['authorization' => 'Bearer ' . $vendToken]
        ));

        // Nuevo login con cuenta inactiva -> 403
        $reLogin = $this->router->dispatch(new RequestContext(
            'cp13-3',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'vendedor2', 'password' => 'Vendedor1234!', 'client_mode' => 'pos_token']
        ));

        // Assert
        $this->assertSame(200, $desact->statusCode);
        $this->assertFalse($desact->payload['data']['activo']);
        $this->assertSame(401, $usoTokenPrevio->statusCode);
        $this->assertSame(403, $reLogin->statusCode);
    }

    public function testCp14DesbloqueoAdministrativoTrasTercerFallo(): void
    {
        // Arrange: bloquear vendedor1 (id = 2) con 3 fallos consecutivos
        for ($i = 0; $i < 3; $i++) {
            $this->router->dispatch(new RequestContext(
                'cp14-fail-' . $i,
                'POST',
                '/api/v1/auth/login',
                [],
                ['username' => 'vendedor1', 'password' => 'Erronea', 'client_mode' => 'pos_token']
            ));
        }

        $bloqueado = $this->router->dispatch(new RequestContext(
            'cp14-chk',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'vendedor1', 'password' => 'Vendedor1234!', 'client_mode' => 'pos_token']
        ));
        $this->assertSame(403, $bloqueado->statusCode);

        // Act: admin desbloquea cuenta
        $adminToken = $this->loginToken('admin', 'Admin1234!');
        $desbloqueo = $this->router->dispatch(new RequestContext(
            'cp14-unblock',
            'PATCH',
            '/api/v1/usuarios/2/desbloquear',
            [],
            ['motivo' => 'Identidad validada'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));

        $loginPost = $this->router->dispatch(new RequestContext(
            'cp14-ok',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'vendedor1', 'password' => 'Vendedor1234!', 'client_mode' => 'pos_token']
        ));

        // Assert
        $this->assertSame(200, $desbloqueo->statusCode);
        $this->assertFalse($desbloqueo->payload['data']['bloqueado']);
        $this->assertSame(200, $loginPost->statusCode);
    }

    public function testCp73ReseteoPasswordBcrypt12RevocaSesionesPrevias(): void
    {
        // Arrange
        $adminToken = $this->loginToken('admin', 'Admin1234!');
        $vendToken = $this->loginToken('vendedor1', 'Vendedor1234!');

        // Act: rechaza clave corta -> 422
        $corta = $this->router->dispatch(new RequestContext(
            'cp73-short',
            'PATCH',
            '/api/v1/usuarios/2/reset-password',
            [],
            ['new_password' => '1234567'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));

        // Act: reset válido -> 200
        $reset = $this->router->dispatch(new RequestContext(
            'cp73-ok',
            'PATCH',
            '/api/v1/usuarios/2/reset-password',
            [],
            ['new_password' => 'NuevaClave2026!'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));

        $tokenPrevio = $this->router->dispatch(new RequestContext(
            'cp73-rev',
            'GET',
            '/api/v1/locales',
            [],
            [],
            ['authorization' => 'Bearer ' . $vendToken]
        ));

        $claveVieja = $this->router->dispatch(new RequestContext(
            'cp73-old',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'vendedor1', 'password' => 'Vendedor1234!', 'client_mode' => 'pos_token']
        ));

        $claveNueva = $this->router->dispatch(new RequestContext(
            'cp73-new',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'vendedor1', 'password' => 'NuevaClave2026!', 'client_mode' => 'pos_token']
        ));

        $usuario = $this->usuarios->buscarPorId(2);

        // Assert
        $this->assertSame(422, $corta->statusCode);
        $this->assertSame(200, $reset->statusCode);
        $this->assertSame(401, $tokenPrevio->statusCode);
        $this->assertSame(401, $claveVieja->statusCode);
        $this->assertSame(200, $claveNueva->statusCode);
        $this->assertNotNull($usuario);
        $this->assertSame(12, password_get_info($usuario->passwordHash())['options']['cost'] ?? null);
    }
}
