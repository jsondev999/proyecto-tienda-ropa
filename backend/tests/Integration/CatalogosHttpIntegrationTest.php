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

final class CatalogosHttpIntegrationTest extends TestCase
{
    private PDO $pdo;
    private Router $router;
    private string $logFile;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        SqliteSmokeBootstrapper::boot($this->pdo);

        // Tabla auxiliar para asegurar restricción ON DELETE RESTRICT real sobre categorias
        $this->pdo->exec('DROP TABLE IF EXISTS productos');
        $this->pdo->exec(
            'CREATE TABLE productos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                categoria_id INTEGER NOT NULL,
                marca_id INTEGER NOT NULL,
                codigo_modelo TEXT NOT NULL UNIQUE,
                nombre TEXT NOT NULL,
                descripcion TEXT,
                precio_compra REAL NOT NULL,
                precio_venta REAL NOT NULL,
                activo INTEGER NOT NULL DEFAULT 1,
                FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE RESTRICT,
                FOREIGN KEY (marca_id) REFERENCES marcas(id) ON DELETE RESTRICT
            )'
        );
        $this->pdo->exec(
            "INSERT INTO productos (id, categoria_id, marca_id, codigo_modelo, nombre, precio_compra, precio_venta)
             VALUES (1, 1, 1, 'CAM-OXF-01', 'Camisa Oxford Slim Fit', 68.00, 129.90)"
        );

        $this->logFile = sys_get_temp_dir() . '/sysell-catalogos-int-' . uniqid() . '.log';
        $usuarios = new PdoUsuarioRepository($this->pdo);
        $auditoria = new PdoAuditoriaRepository($this->pdo);
        $hasher = new BcryptPasswordHasher();
        $tokens = new SanctumStyleTokenIssuer('catalogos_http_secret_32_characters_ok');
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
            $catalogosHandler
        );
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
    }

    public function testEndpointsCatalogosYLocalesValidanAuthRbacHexDuplicadosYBloqueoRf28(): void
    {
        // Arrange: tokens de vendedor1 y admin
        $vendLogin = $this->router->dispatch(new RequestContext(
            'c-1',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'vendedor1', 'password' => 'Vendedor1234!', 'client_mode' => 'pos_token']
        ));
        $vendToken = (string) $vendLogin->payload['data']['token'];

        $adminLogin = $this->router->dispatch(new RequestContext(
            'c-2',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'admin', 'password' => 'Admin1234!', 'client_mode' => 'pos_token']
        ));
        $adminToken = (string) $adminLogin->payload['data']['token'];

        // Assert 401 sin auth
        $unauthLocales = $this->router->dispatch(new RequestContext('c-3', 'GET', '/api/v1/locales'));
        $this->assertSame(401, $unauthLocales->statusCode);

        // Assert Vendedor puede leer GET /locales y GET /catalogos/colores, pero NO mutar (403)
        $vendLocales = $this->router->dispatch(new RequestContext('c-4', 'GET', '/api/v1/locales', [], [], ['authorization' => 'Bearer ' . $vendToken]));
        $vendColores = $this->router->dispatch(new RequestContext('c-5', 'GET', '/api/v1/catalogos/colores', [], [], ['authorization' => 'Bearer ' . $vendToken]));
        $vendCreate = $this->router->dispatch(new RequestContext(
            'c-6',
            'POST',
            '/api/v1/catalogos/categorias',
            [],
            ['nombre' => 'Polos'],
            ['authorization' => 'Bearer ' . $vendToken]
        ));
        $this->assertSame(200, $vendLocales->statusCode);
        $this->assertCount(2, $vendLocales->payload['data']);
        $this->assertSame(200, $vendColores->statusCode);
        $this->assertSame(403, $vendCreate->statusCode);

        // Act: Admin intenta HEX inválido -> 422; luego crea color válido -> 201
        $badHex = $this->router->dispatch(new RequestContext(
            'c-7',
            'POST',
            '/api/v1/catalogos/colores',
            [],
            ['nombre' => 'Burdeos', 'codigo_hex' => '#12ZZ99'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(422, $badHex->statusCode);

        $goodColor = $this->router->dispatch(new RequestContext(
            'c-8',
            'POST',
            '/api/v1/catalogos/colores',
            [],
            ['nombre' => 'Burdeos', 'codigo_hex' => '#7f1d1d'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(201, $goodColor->statusCode);
        $this->assertSame('#7F1D1D', $goodColor->payload['data']['codigo_hex']);

        // Act: duplicado -> 409
        $dupColor = $this->router->dispatch(new RequestContext(
            'c-9',
            'POST',
            '/api/v1/catalogos/colores',
            [],
            ['nombre' => 'Burdeos', 'codigo_hex' => '#7F1D1D'],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(409, $dupColor->statusCode);

        // Act: actualizar color -> 200
        $colorId = (int) $goodColor->payload['data']['id'];
        $updColor = $this->router->dispatch(new RequestContext(
            'c-10',
            'PUT',
            '/api/v1/catalogos/colores/' . $colorId,
            [],
            ['nombre' => 'Vino Tinto', 'codigo_hex' => '#6B1D2F', 'activo' => true],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(200, $updColor->statusCode);
        $this->assertSame('Vino Tinto', $updColor->payload['data']['nombre']);

        // Act: eliminar categoría #1 usada por productos -> 409 (RF-28 / ON DELETE RESTRICT)
        $delInUse = $this->router->dispatch(new RequestContext(
            'c-11',
            'DELETE',
            '/api/v1/catalogos/categorias/1',
            [],
            [],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(409, $delInUse->statusCode);

        // Act: eliminar categoría #2 sin productos -> 200; inexistente -> 404
        $delFree = $this->router->dispatch(new RequestContext(
            'c-12',
            'DELETE',
            '/api/v1/catalogos/categorias/2',
            [],
            [],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(200, $delFree->statusCode);

        $delNotFound = $this->router->dispatch(new RequestContext(
            'c-13',
            'DELETE',
            '/api/v1/catalogos/categorias/999',
            [],
            [],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(404, $delNotFound->statusCode);
    }
}
