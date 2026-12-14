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
use Sysell\Application\Productos\EliminarProductoProtegidoHandler;
use Sysell\Application\Productos\RegistrarProductoConVariantesHandler;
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
use Sysell\Infrastructure\Persistence\PdoProductoAdminRepository;
use Sysell\Infrastructure\Persistence\PdoTallaRepository;
use Sysell\Infrastructure\Persistence\PdoUsuarioRepository;
use Sysell\Infrastructure\Persistence\SqliteSmokeBootstrapper;
use Sysell\Infrastructure\Security\BcryptPasswordHasher;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;
use Sysell\Presentation\Http\RequestContext;
use Sysell\Presentation\Http\Router;

final class ProductosHttpPdoIntegrationTest extends TestCase
{
    private PDO $pdo;
    private Router $router;
    private string $logFile;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        SqliteSmokeBootstrapper::boot($this->pdo);

        // Simulamos una venta histórica para el producto #1 (variante #1) para verificar RF-17
        $this->pdo->exec(
            "INSERT INTO ventas (id, numero_ticket, local_id, usuario_id, subtotal, descuento, total, estado)
             VALUES (1, 'TICK-L1-000001', 1, 2, 129.90, 0, 129.90, 'COMPLETADA')"
        );
        $this->pdo->exec(
            'INSERT INTO detalle_ventas (venta_id, variante_id, cantidad, precio_unitario, costo_unitario, subtotal)
             VALUES (1, 1, 1, 129.90, 68.00, 129.90)'
        );

        $this->logFile = sys_get_temp_dir() . '/sysell-productos-int-' . uniqid() . '.log';
        $usuarios = new PdoUsuarioRepository($this->pdo);
        $categorias = new PdoCategoriaRepository($this->pdo);
        $marcas = new PdoMarcaRepository($this->pdo);
        $tallas = new PdoTallaRepository($this->pdo);
        $colores = new PdoColorRepository($this->pdo);
        $metodosPago = new PdoMetodoPagoRepository($this->pdo);
        $locales = new PdoLocalRepository($pdo = $this->pdo);
        $productosAdmin = new PdoProductoAdminRepository($pdo);
        $auditoria = new PdoAuditoriaRepository($pdo);
        $hasher = new BcryptPasswordHasher();
        $tokens = new SanctumStyleTokenIssuer('productos_http_secret_32_characters');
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
            new GestionCatalogosMaestrosHandler($categorias, $marcas, $tallas, $colores, $metodosPago, $locales, $auditoria),
            new GestionUsuariosHandler($usuarios, $hasher, $tokens, $auditoria),
            new RegistrarProductoConVariantesHandler($productosAdmin, $categorias, $marcas, $tallas, $colores, $auditoria),
            new EliminarProductoProtegidoHandler($productosAdmin, $auditoria),
            $productosAdmin
        );
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
    }

    public function testAltaAtomicaEnCuatroTablasRollbackEnSkuDuplicadoYBajaProtegidaRf17(): void
    {
        // Arrange
        $adminLogin = $this->router->dispatch(new RequestContext(
            'p-1',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'admin', 'password' => 'Admin1234!', 'client_mode' => 'pos_token']
        ));
        $adminToken = (string) $adminLogin->payload['data']['token'];

        $vendLogin = $this->router->dispatch(new RequestContext(
            'p-2',
            'POST',
            '/api/v1/auth/login',
            [],
            ['username' => 'vendedor1', 'password' => 'Vendedor1234!', 'client_mode' => 'pos_token']
        ));
        $vendToken = (string) $vendLogin->payload['data']['token'];

        // Assert RBAC: vendedor no puede registrar ni eliminar productos (403), pero sí listar (200)
        $vendList = $this->router->dispatch(new RequestContext('p-3', 'GET', '/api/v1/productos', [], [], ['authorization' => 'Bearer ' . $vendToken]));
        $vendPost = $this->router->dispatch(new RequestContext('p-4', 'POST', '/api/v1/productos', [], ['nombre' => 'No'], ['authorization' => 'Bearer ' . $vendToken]));
        $this->assertSame(200, $vendList->statusCode);
        $this->assertSame(403, $vendPost->statusCode);

        // Act: registro atómico válido en 4 tablas
        $createOk = $this->router->dispatch(new RequestContext(
            'p-5',
            'POST',
            '/api/v1/productos',
            [],
            [
                'categoria_id' => 1,
                'marca_id' => 1,
                'codigo_modelo' => 'LIN-09',
                'nombre' => 'Camisa Lino Verano',
                'descripcion' => 'Lino italiano fresco',
                'precio_compra' => 55.00,
                'precio_venta' => 119.00,
                'imagenes' => ['https://cdn.machis.pe/lin09-1.jpg', 'https://cdn.machis.pe/lin09-2.jpg'],
                'variantes' => [
                    ['talla_id' => 1, 'color_id' => 1, 'stock_inicial_l1' => 10, 'stock_inicial_l2' => 4],
                    ['talla_id' => 2, 'color_id' => 2, 'stock_inicial_l1' => 7, 'stock_inicial_l2' => 8],
                ],
            ],
            ['authorization' => 'Bearer ' . $adminToken]
        ));

        $this->assertSame(201, $createOk->statusCode);
        $nuevoProdId = (int) $createOk->payload['data']['id'];
        $this->assertSame('CAM-LIN09-AZU-M', $createOk->payload['data']['variantes'][0]['sku']);
        $this->assertSame('CAM-LIN09-BLA-L', $createOk->payload['data']['variantes'][1]['sku']);

        // Verificar persistencia real en las 4 tablas
        $imgCount = (int) $this->pdo->query("SELECT COUNT(*) FROM imagenes_producto WHERE producto_id = {$nuevoProdId}")->fetchColumn();
        $varCount = (int) $this->pdo->query("SELECT COUNT(*) FROM variantes_producto WHERE producto_id = {$nuevoProdId}")->fetchColumn();
        $invCount = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM inventario i INNER JOIN variantes_producto v ON v.id = i.variante_id WHERE v.producto_id = {$nuevoProdId}"
        )->fetchColumn();
        $this->assertSame(2, $imgCount);
        $this->assertSame(2, $varCount);
        $this->assertSame(4, $invCount);

        // Act: fallo por SKU duplicado -> 409 y rollback atómico (no deja producto huérfano)
        $prodAntes = (int) $this->pdo->query('SELECT COUNT(*) FROM productos')->fetchColumn();
        $dupSku = $this->router->dispatch(new RequestContext(
            'p-6',
            'POST',
            '/api/v1/productos',
            [],
            [
                'categoria_id' => 1,
                'marca_id' => 1,
                'codigo_modelo' => 'NUEVO-99',
                'nombre' => 'Prenda Fallida Rollback',
                'precio_compra' => 40.00,
                'precio_venta' => 89.00,
                'imagenes' => ['https://cdn.machis.pe/rollback.jpg'],
                'variantes' => [
                    ['talla_id' => 1, 'color_id' => 1, 'sku' => 'CAM-LIN09-AZU-M', 'stock_inicial_l1' => 5, 'stock_inicial_l2' => 5],
                ],
            ],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $prodDespues = (int) $this->pdo->query('SELECT COUNT(*) FROM productos')->fetchColumn();
        $this->assertSame(409, $dupSku->statusCode);
        $this->assertSame($prodAntes, $prodDespues);

        // Act: baja protegida RF-17 sobre producto #1 (con ventas históricas)
        $delForce = $this->router->dispatch(new RequestContext(
            'p-7',
            'DELETE',
            '/api/v1/productos/1',
            ['forzar_fisico' => 'true'],
            [],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(409, $delForce->statusCode);

        $delSoft = $this->router->dispatch(new RequestContext(
            'p-8',
            'DELETE',
            '/api/v1/productos/1',
            [],
            [],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(200, $delSoft->statusCode);
        $this->assertSame('DESACTIVACION_LOGICA', $delSoft->payload['data']['modo']);
        $this->assertSame(0, (int) $this->pdo->query('SELECT activo FROM productos WHERE id = 1')->fetchColumn());

        // Act: baja sobre producto nuevo (sin ventas históricas) -> eliminación física limpia en cascada
        $delHard = $this->router->dispatch(new RequestContext(
            'p-9',
            'DELETE',
            '/api/v1/productos/' . $nuevoProdId,
            [],
            [],
            ['authorization' => 'Bearer ' . $adminToken]
        ));
        $this->assertSame(200, $delHard->statusCode);
        $this->assertSame('ELIMINACION_FISICA', $delHard->payload['data']['modo']);
        $this->assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM productos WHERE id = {$nuevoProdId}")->fetchColumn());
        $this->assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM variantes_producto WHERE producto_id = {$nuevoProdId}")->fetchColumn());
    }
}
