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
use Sysell\Application\Productos\ActualizarProductoHandler;
use Sysell\Application\Productos\EliminarProductoProtegidoHandler;
use Sysell\Application\Productos\RegistrarProductoConVariantesHandler;
use Sysell\Application\Usuarios\GestionUsuariosHandler;
use Sysell\Application\Ventas\RegistrarVentaHandler;
use Sysell\Infrastructure\Observability\StructuredJsonLogger;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryHealthChecker;
use Sysell\Infrastructure\Persistence\PdoAuditoriaRepository;
use Sysell\Infrastructure\Persistence\PdoCatalogoPublicoRepository;
use Sysell\Infrastructure\Persistence\PdoCategoriaRepository;
use Sysell\Infrastructure\Persistence\PdoColorRepository;
use Sysell\Infrastructure\Persistence\PdoLocalRepository;
use Sysell\Infrastructure\Persistence\PdoMarcaRepository;
use Sysell\Infrastructure\Persistence\PdoMetodoPagoRepository;
use Sysell\Infrastructure\Persistence\PdoProductoAdminRepository;
use Sysell\Infrastructure\Persistence\PdoTallaRepository;
use Sysell\Infrastructure\Persistence\PdoUsuarioRepository;
use Sysell\Infrastructure\Persistence\PdoVentaRepository;
use Sysell\Infrastructure\Persistence\SqliteSmokeBootstrapper;
use Sysell\Infrastructure\Security\BcryptPasswordHasher;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;
use Sysell\Presentation\Http\RequestContext;
use Sysell\Presentation\Http\Router;

/**
 * Integración PDO/HTTP de PUT /api/v1/productos/{id} (TSK-05.1 / RF-16, CP-16).
 * Verifica preservación de SKU, RBAC, validación tarifaria y reflejo inmediato en catálogo web y POS.
 */
final class ActualizarProductoHttpPdoIntegrationTest extends TestCase
{
    private PDO $pdo;
    private Router $router;
    private string $logFile;
    private int $seq = 0;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        SqliteSmokeBootstrapper::boot($this->pdo);

        $this->logFile = sys_get_temp_dir() . '/sysell-upd-prod-' . uniqid() . '.log';
        $usuarios = new PdoUsuarioRepository($this->pdo);
        $categorias = new PdoCategoriaRepository($this->pdo);
        $marcas = new PdoMarcaRepository($this->pdo);
        $tallas = new PdoTallaRepository($this->pdo);
        $colores = new PdoColorRepository($this->pdo);
        $metodosPago = new PdoMetodoPagoRepository($this->pdo);
        $locales = new PdoLocalRepository($this->pdo);
        $productosAdmin = new PdoProductoAdminRepository($this->pdo);
        $catalogo = new PdoCatalogoPublicoRepository($this->pdo);
        $ventas = new PdoVentaRepository($this->pdo);
        $auditoria = new PdoAuditoriaRepository($this->pdo);
        $hasher = new BcryptPasswordHasher();
        $tokens = new SanctumStyleTokenIssuer('actualizar_producto_secret_32_chars');
        $health = new InMemoryHealthChecker();

        $this->router = new Router(
            new LoginCommandHandler($usuarios, $hasher, $tokens, $auditoria),
            new LogoutCommandHandler($tokens, $auditoria),
            new ListarCatalogoPublicoHandler($catalogo),
            new BuscarCatalogoPredictivoHandler($catalogo),
            new ObtenerFichaPrendaPublicaHandler($catalogo),
            new RegistrarVentaHandler($ventas, $ventas, $auditoria),
            $tokens,
            static fn (): bool => $health->check(),
            new StructuredJsonLogger($this->logFile),
            new GestionCatalogosMaestrosHandler($categorias, $marcas, $tallas, $colores, $metodosPago, $locales, $auditoria),
            new GestionUsuariosHandler($usuarios, $hasher, $tokens, $auditoria),
            new RegistrarProductoConVariantesHandler($productosAdmin, $categorias, $marcas, $tallas, $colores, $auditoria),
            new EliminarProductoProtegidoHandler($productosAdmin, $auditoria),
            $productosAdmin,
            new ActualizarProductoHandler($productosAdmin, $auditoria)
        );
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
    }

    public function testPutProductoActualizaPreciosPreservaSkuYSeReflejaDeInmediatoEnPosYCatalogo(): void
    {
        // Arrange
        $adminToken = $this->login('admin', 'Admin1234!');
        $vendedorToken = $this->login('vendedor1', 'Vendedor1234!');

        // Assert RBAC: sin token -> 401; vendedor -> 403
        $sinToken = $this->call('PUT', '/api/v1/productos/1', [
            'nombre' => 'Cambio no autorizado',
            'precio_compra' => 60.00,
            'precio_venta' => 120.00,
        ]);
        $comoVendedor = $this->call('PUT', '/api/v1/productos/1', [
            'nombre' => 'Cambio por vendedor',
            'precio_compra' => 60.00,
            'precio_venta' => 120.00,
        ], $vendedorToken);
        $this->assertSame(401, $sinToken->statusCode);
        $this->assertSame(403, $comoVendedor->statusCode);

        // Assert validaciones 422 y 404 sin alterar la fila en BD
        $ventaMenor = $this->call('PUT', '/api/v1/productos/1', [
            'nombre' => 'Camisa Inválida',
            'precio_compra' => 100.00,
            'precio_venta' => 90.00,
        ], $adminToken);
        $ventaIgual = $this->call('PUT', '/api/v1/productos/1', [
            'nombre' => 'Camisa Inválida',
            'precio_compra' => 100.00,
            'precio_venta' => 100.00,
        ], $adminToken);
        $noNumerico = $this->call('PUT', '/api/v1/productos/1', [
            'nombre' => 'Camisa Inválida',
            'precio_compra' => 'abc',
            'precio_venta' => 150.00,
        ], $adminToken);
        $noExiste = $this->call('PUT', '/api/v1/productos/9999', [
            'nombre' => 'Inexistente',
            'precio_compra' => 50.00,
            'precio_venta' => 99.00,
        ], $adminToken);
        $this->assertSame(422, $ventaMenor->statusCode);
        $this->assertSame(422, $ventaIgual->statusCode);
        $this->assertSame(422, $noNumerico->statusCode);
        $this->assertSame(404, $noExiste->statusCode);

        // Act: actualización válida (RF-16)
        $upd = $this->call('PUT', '/api/v1/productos/1', [
            'nombre' => 'Camisa Oxford Slim Fit Premium',
            'descripcion' => 'Algodón pima actualización temporada',
            'precio_compra' => 75.00,
            'precio_venta' => 149.90,
            'activo' => true,
        ], $adminToken);

        $this->assertSame(200, $upd->statusCode);
        $this->assertSame('Camisa Oxford Slim Fit Premium', $upd->payload['data']['nombre']);
        $this->assertSame('CAM-OXF-01', $upd->payload['data']['codigo_modelo']);
        $this->assertSame(75.00, $upd->payload['data']['precio_compra']);
        $this->assertSame(149.90, $upd->payload['data']['precio_venta']);

        // Assert: SKUs de variantes preservados intactos en BD
        $skus = $this->pdo
            ->query('SELECT sku FROM variantes_producto WHERE producto_id = 1 ORDER BY id ASC')
            ->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame(['CAM-OXF-AZM-M', 'CAM-OXF-BLA-L'], $skus);

        // Assert DoD 1: reflejo inmediato en Catálogo Digital Público (sin exponer precio_compra)
        $catalogoRes = $this->call('GET', '/api/v1/catalogo');
        $fichaRes = $this->call('GET', '/api/v1/catalogo/1');
        $this->assertSame(200, $catalogoRes->statusCode);
        $this->assertSame(200, $fichaRes->statusCode);
        $this->assertSame('Camisa Oxford Slim Fit Premium', $fichaRes->payload['data']['nombre']);
        $this->assertSame(149.90, $fichaRes->payload['data']['precio_venta']);
        $this->assertArrayNotHasKey('precio_compra', $fichaRes->payload['data']);

        // Assert DoD 2: reflejo inmediato en POS (usa nuevo precio 149.90 aunque cliente envíe precio anterior 129.90)
        $ventaPos = $this->call('POST', '/api/v1/ventas', [
            'items' => [['variante_id' => 1, 'cantidad' => 1, 'precio_unitario' => 129.90]],
            'pagos' => [['metodo_pago_id' => 1, 'monto' => 149.90, 'monto_recibido' => 150.00]],
        ], $vendedorToken);
        $this->assertSame(201, $ventaPos->statusCode);
        $this->assertSame(149.90, $ventaPos->payload['data']['total']);
        $this->assertSame(0.10, $ventaPos->payload['data']['vuelto_total']);

        // Assert: filtro tarifario en listado administrativo refleja el nuevo precio
        $filtrado = $this->call('GET', '/api/v1/productos', [], $adminToken);
        $this->assertSame(200, $filtrado->statusCode);
        $rango = $this->router->dispatch(new RequestContext(
            'rango-tarifa',
            'GET',
            '/api/v1/productos',
            ['precio_min' => '145', 'precio_max' => '155'],
            [],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(200, $rango->statusCode);
        $this->assertSame([1], array_column($rango->payload['data'], 'id'));

        // Assert: auditoría registrada
        $auditCount = (int) $this->pdo
            ->query("SELECT COUNT(*) FROM auditoria WHERE accion = 'PRODUCTO_ACTUALIZADO' AND entidad = 'productos' AND entidad_id = 1")
            ->fetchColumn();
        $this->assertSame(1, $auditCount);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function call(string $method, string $path, array $body = [], ?string $token = null): \Sysell\Presentation\Http\JsonResponse
    {
        $headers = $token !== null ? ['authorization' => 'Bearer ' . $token] : [];

        return $this->router->dispatch(new RequestContext('upd-' . (++$this->seq), $method, $path, [], $body, $headers));
    }

    private function login(string $username, string $password): string
    {
        $res = $this->call('POST', '/api/v1/auth/login', [
            'username' => $username,
            'password' => $password,
            'client_mode' => 'pos_token',
        ]);
        $this->assertSame(200, $res->statusCode);

        return (string) $res->payload['data']['token'];
    }
}
