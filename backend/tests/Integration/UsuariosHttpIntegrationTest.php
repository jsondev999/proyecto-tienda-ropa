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
use Sysell\Application\Usuarios\GestionUsuariosHandler;
use Sysell\Application\Ventas\RegistrarVentaHandler;
use Sysell\Infrastructure\Observability\StructuredJsonLogger;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryCatalogoPublicoRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryHealthChecker;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryInventarioStockRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryVentaRepository;
use Sysell\Infrastructure\Persistence\PdoAuditoriaRepository;
use Sysell\Infrastructure\Persistence\PdoUsuarioRepository;
use Sysell\Infrastructure\Persistence\SqliteSmokeBootstrapper;
use Sysell\Infrastructure\Security\BcryptPasswordHasher;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;
use Sysell\Presentation\Http\RequestContext;
use Sysell\Presentation\Http\Router;

final class UsuariosHttpIntegrationTest extends TestCase
{
    private PDO $pdo;
    private Router $router;
    private string $logFile;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        SqliteSmokeBootstrapper::boot($this->pdo);

        $this->logFile = sys_get_temp_dir() . '/sysell-usuarios-int-' . uniqid() . '.log';
        $usuarios = new PdoUsuarioRepository($this->pdo);
        $auditoria = new PdoAuditoriaRepository($this->pdo);
        $hasher = new BcryptPasswordHasher();
        $tokens = new SanctumStyleTokenIssuer('usuarios_http_secret_32_characters_ok');
        $catalogo = new InMemoryCatalogoPublicoRepository();
        $inventario = new InMemoryInventarioStockRepository();
        $ventas = new InMemoryVentaRepository();
        $health = new InMemoryHealthChecker();
        $logger = new StructuredJsonLogger($this->logFile);

        $this->router = new Router(
            new LoginCommandHandler($usuarios, $hasher, $tokens, $auditoria),
            new LogoutCommandHandler($tokens, $auditoria),
            new ListarCatalogoPublicoHandler($catalogo),
            new BuscarCatalogoPredictivoHandler($catalogo),
            new ObtenerFichaPrendaPublicaHandler($catalogo),
            new RegistrarVentaHandler($ventas, $inventario, $auditoria),
            $tokens,
            static fn (): bool => $health->check(),
            $logger,
            usuariosHandler: new GestionUsuariosHandler($usuarios, $hasher, $tokens, $auditoria)
        );
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
    }

    public function testFlujoCompletoCrudUsuariosRbacDesbloqueoDesactivacionYResetPassword(): void
    {
        // Arrange: obtener tokens de admin y vendedor1
        $adminLogin = $this->router->dispatch(new RequestContext(
            'u-1',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'admin', 'password' => 'Admin1234!', 'client_mode' => 'pos_token']
        ));
        $adminToken = (string) $adminLogin->payload['data']['token'];

        $vendLogin = $this->router->dispatch(new RequestContext(
            'u-2',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'vendedor1', 'password' => 'Vendedor1234!', 'client_mode' => 'pos_token']
        ));
        $vendToken = (string) $vendLogin->payload['data']['token'];

        // Assert RBAC: vendedor1 no puede crear ni listar usuarios (403)
        $vendCreate = $this->router->dispatch(new RequestContext(
            'u-3',
            'POST',
            '/api/v1/usuarios',
            [],
            ['nombre_completo' => 'No Permitido', 'documento_identidad' => '70000001', 'username' => 'noperm', 'password' => 'Clave1234!', 'rol' => 'VENDEDOR'],
            ['authorization' => 'Bearer ' . $vendToken]
        ));
        $this->assertSame(403, $vendCreate->statusCode);

        // Act: admin lista usuarios (200) y crea uno nuevo (201)
        $listRes = $this->router->dispatch(new RequestContext(
            'u-4',
            'GET',
            '/api/v1/usuarios',
            ['page' => '1', 'pageSize' => '10'],
            [],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(200, $listRes->statusCode);
        $this->assertCount(3, $listRes->payload['data']);

        $createRes = $this->router->dispatch(new RequestContext(
            'u-5',
            'POST',
            '/api/v1/usuarios',
            [],
            [
                'local_id' => 2,
                'nombre_completo' => 'Diego Quispe',
                'documento_identidad' => '75556677',
                'username' => 'dquispe',
                'password' => 'Diego1234!',
                'rol' => 'VENDEDOR',
            ],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(201, $createRes->statusCode);
        $newId = (int) $createRes->payload['data']['id'];
        $this->assertArrayNotHasKey('password_hash', $createRes->payload['data']);

        // Act: duplicado -> 422
        $dupRes = $this->router->dispatch(new RequestContext(
            'u-6',
            'POST',
            '/api/v1/usuarios',
            [],
            [
                'nombre_completo' => 'Duplicado',
                'documento_identidad' => '75556677',
                'username' => 'dquispe_otro',
                'password' => 'Diego1234!',
                'rol' => 'VENDEDOR',
            ],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(422, $dupRes->statusCode);

        // Act: actualizar usuario
        $updateRes = $this->router->dispatch(new RequestContext(
            'u-7',
            'PUT',
            '/api/v1/usuarios/' . $newId,
            [],
            ['nombre_completo' => 'Diego Quispe Senior', 'local_id' => 1, 'rol' => 'ADMINISTRADOR'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(200, $updateRes->statusCode);
        $this->assertSame('Diego Quispe Senior', $updateRes->payload['data']['nombre_completo']);

        // Act: nuevo usuario inicia sesión, luego admin resetea clave -> token anterior revocado
        $userLogin = $this->router->dispatch(new RequestContext(
            'u-8',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'dquispe', 'password' => 'Diego1234!', 'client_mode' => 'pos_token']
        ));
        $userToken = (string) $userLogin->payload['data']['token'];
        $this->assertSame(200, $userLogin->statusCode);

        $resetRes = $this->router->dispatch(new RequestContext(
            'u-9',
            'PATCH',
            '/api/v1/usuarios/' . $newId . '/reset-password',
            [],
            ['new_password' => 'NuevaClave99!'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(200, $resetRes->statusCode);

        $tokenRevokedCheck = $this->router->dispatch(new RequestContext(
            'u-10',
            'POST',
            '/api/v1/auth/logout',
            [],
            [],
            ['authorization' => 'Bearer ' . $userToken]
        ));
        $this->assertSame(401, $tokenRevokedCheck->statusCode);

        // Act: desbloquear y desactivar
        $unlockRes = $this->router->dispatch(new RequestContext(
            'u-11',
            'PATCH',
            '/api/v1/usuarios/' . $newId . '/desbloquear',
            [],
            ['motivo' => 'Desbloqueo preventivo'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(200, $unlockRes->statusCode);

        $deactivateRes = $this->router->dispatch(new RequestContext(
            'u-12',
            'PATCH',
            '/api/v1/usuarios/' . $newId . '/desactivar',
            [],
            ['motivo' => 'Fin de turno'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(200, $deactivateRes->statusCode);
        $this->assertFalse($deactivateRes->payload['data']['activo']);

        // Act: 404 en usuario inexistente
        $notFoundRes = $this->router->dispatch(new RequestContext(
            'u-13',
            'PATCH',
            '/api/v1/usuarios/9999/desbloquear',
            [],
            [],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(404, $notFoundRes->statusCode);
    }
}
