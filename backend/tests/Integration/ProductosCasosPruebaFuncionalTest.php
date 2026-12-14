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
use Sysell\Presentation\Http\JsonResponse;
use Sysell\Presentation\Http\RequestContext;
use Sysell\Presentation\Http\Router;

/**
 * Pruebas funcionales de Prendas, Stock Inicial y Baja Protegida (TSK-04.4 / HU-04):
 * CP-15, CP-17 y CP-19 ejercitando la pila real Router -> Handler -> repositorios PDO (SQLite).
 */
final class ProductosCasosPruebaFuncionalTest extends TestCase
{
    private PDO $pdo;
    private Router $router;
    private string $logFile;
    private int $seq = 0;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        SqliteSmokeBootstrapper::boot($this->pdo);

        $this->logFile = sys_get_temp_dir() . '/sysell-qa-prod-' . uniqid() . '.log';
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
        $tokens = new SanctumStyleTokenIssuer('qa_productos_funcional_secret_32_ch');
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

    public function testCp15RegistroPrendaGaleriaHdSkuAutomaticoValidacionRf74YProyeccionPublica(): void
    {
        // Arrange
        $adminToken = $this->login('admin', 'Admin1234!');

        // Act: rechaza margen inválido (precio_venta <= precio_compra -> 422) y catálogo inexistente (RF-74 -> 422)
        $margenInvalido = $this->call('POST', '/api/v1/productos', [
            'categoria_id' => 1,
            'marca_id' => 1,
            'codigo_modelo' => 'SACO-01',
            'nombre' => 'Saco Cruzado Lana',
            'precio_compra' => 180.00,
            'precio_venta' => 180.00,
            'variantes' => [['talla_id' => 1, 'color_id' => 1, 'stock_inicial_l1' => 2, 'stock_inicial_l2' => 2]],
        ], $adminToken);

        $catalogoInexistente = $this->call('POST', '/api/v1/productos', [
            'categoria_id' => 999,
            'marca_id' => 1,
            'codigo_modelo' => 'SACO-01',
            'nombre' => 'Saco Cruzado Lana',
            'precio_compra' => 180.00,
            'precio_venta' => 320.00,
            'variantes' => [['talla_id' => 1, 'color_id' => 1, 'stock_inicial_l1' => 2, 'stock_inicial_l2' => 2]],
        ], $adminToken);

        $urlInvalida = $this->call('POST', '/api/v1/productos', [
            'categoria_id' => 1,
            'marca_id' => 1,
            'codigo_modelo' => 'SACO-01',
            'nombre' => 'Saco Cruzado Lana',
            'precio_compra' => 180.00,
            'precio_venta' => 320.00,
            'imagenes' => ['javascript:alert(1)'],
            'variantes' => [['talla_id' => 1, 'color_id' => 1]],
        ], $adminToken);

        $parRepetido = $this->call('POST', '/api/v1/productos', [
            'categoria_id' => 1,
            'marca_id' => 1,
            'codigo_modelo' => 'SACO-01',
            'nombre' => 'Saco Cruzado Lana',
            'precio_compra' => 180.00,
            'precio_venta' => 320.00,
            'variantes' => [
                ['talla_id' => 1, 'color_id' => 1],
                ['talla_id' => 1, 'color_id' => 1],
            ],
        ], $adminToken);

        // Act: alta válida atómica en 4 tablas con galería HD y SKU automático
        $altaOk = $this->call('POST', '/api/v1/productos', [
            'categoria_id' => 1,
            'marca_id' => 1,
            'codigo_modelo' => 'oxf-15',
            'nombre' => 'Camisa Oxford Ejecutiva',
            'descripcion' => 'Corte sastre en algodón egipcio',
            'precio_compra' => 62.00,
            'precio_venta' => 139.90,
            'imagenes' => [
                'https://cdn.machis.pe/oxf15-portada.jpg',
                'https://cdn.machis.pe/oxf15-detalle.jpg',
            ],
            'variantes' => [
                ['talla_id' => 1, 'color_id' => 1, 'codigo_barras' => '7751000000151', 'stock_inicial_l1' => 5, 'stock_inicial_l2' => 3],
                ['talla_id' => 2, 'color_id' => 2, 'codigo_barras' => '7751000000152', 'stock_inicial_l1' => 4, 'stock_inicial_l2' => 6],
            ],
        ], $adminToken);

        // Assert creación y proyección pública sin fuga de precio_compra
        $this->assertSame(422, $margenInvalido->statusCode);
        $this->assertSame(422, $catalogoInexistente->statusCode);
        $this->assertSame(422, $urlInvalida->statusCode);
        $this->assertSame(422, $parRepetido->statusCode);
        $this->assertSame(201, $altaOk->statusCode);

        $nuevoId = (int) $altaOk->payload['data']['id'];
        $this->assertSame('OXF-15', $altaOk->payload['data']['codigo_modelo']);
        $this->assertSame('CAM-OXF15-AZU-M', $altaOk->payload['data']['variantes'][0]['sku']);
        $this->assertSame('CAM-OXF15-BLA-L', $altaOk->payload['data']['variantes'][1]['sku']);

        // Act: consultar ficha pública sin autenticación -> 200 con galería HD y 0 precio_compra
        $fichaPublica = $this->call('GET', '/api/v1/catalogo/' . $nuevoId);
        $this->assertSame(200, $fichaPublica->statusCode);
        $this->assertSame(
            ['https://cdn.machis.pe/oxf15-portada.jpg', 'https://cdn.machis.pe/oxf15-detalle.jpg'],
            $fichaPublica->payload['data']['imagenes']
        );
        $this->assertStringNotContainsString('precio_compra', (string) json_encode($fichaPublica->payload));

        // Act: colisión codigo_modelo -> 409 sin dejar registros huérfanos
        $totalAntes = (int) $this->pdo->query('SELECT COUNT(*) FROM productos')->fetchColumn();
        $duplicado = $this->call('POST', '/api/v1/productos', [
            'categoria_id' => 1,
            'marca_id' => 1,
            'codigo_modelo' => 'OXF-15',
            'nombre' => 'Duplicado',
            'precio_compra' => 60.00,
            'precio_venta' => 120.00,
            'variantes' => [['talla_id' => 1, 'color_id' => 2]],
        ], $adminToken);
        $this->assertSame(409, $duplicado->statusCode);
        $this->assertSame($totalAntes, (int) $this->pdo->query('SELECT COUNT(*) FROM productos')->fetchColumn());
    }

    public function testCp19StockInicialPorLocalL1L2YDescuentoAisladoEnVentaPos(): void
    {
        // Arrange
        $adminToken = $this->login('admin', 'Admin1234!');
        $vendedorL1Token = $this->login('vendedor1', 'Vendedor1234!');

        // Act: rechaza stock inicial negativo -> 422
        $stockNegativo = $this->call('POST', '/api/v1/productos', [
            'categoria_id' => 2,
            'marca_id' => 2,
            'codigo_modelo' => 'CHI-19N',
            'nombre' => 'Pantalón Negativo',
            'precio_compra' => 70.00,
            'precio_venta' => 140.00,
            'variantes' => [['talla_id' => 3, 'color_id' => 3, 'stock_inicial_l1' => -1, 'stock_inicial_l2' => 4]],
        ], $adminToken);
        $this->assertSame(422, $stockNegativo->statusCode);

        // Act: registra prenda con stock inicial diferenciado L1 = 9, L2 = 0
        $alta = $this->call('POST', '/api/v1/productos', [
            'categoria_id' => 2,
            'marca_id' => 2,
            'codigo_modelo' => 'CHI-19',
            'nombre' => 'Pantalón Chino Slim',
            'precio_compra' => 75.00,
            'precio_venta' => 165.00,
            'imagenes' => ['https://cdn.machis.pe/chi19.jpg'],
            'variantes' => [
                ['talla_id' => 3, 'color_id' => 3, 'stock_inicial_l1' => 9, 'stock_inicial_l2' => 0],
            ],
        ], $adminToken);
        $this->assertSame(201, $alta->statusCode);

        $productoId = (int) $alta->payload['data']['id'];
        $varianteId = (int) $alta->payload['data']['variantes'][0]['id'];

        // Assert inventario inicial por local en ficha pública y en BD
        $fichaAntes = $this->call('GET', '/api/v1/catalogo/' . $productoId);
        $this->assertSame(9, $fichaAntes->payload['data']['variantes'][0]['stock_local_1']);
        $this->assertSame(0, $fichaAntes->payload['data']['variantes'][0]['stock_local_2']);

        // Act: vendedor1 registra venta de 2 unidades en Local 1 usando el stock inicial creado
        $ventaPos = $this->call('POST', '/api/v1/ventas', [
            'items' => [['variante_id' => $varianteId, 'cantidad' => 2]],
            'pagos' => [['metodo_pago_id' => 1, 'monto' => 330.00, 'monto_recibido' => 350.00]],
        ], $vendedorL1Token);

        $this->assertSame(201, $ventaPos->statusCode);
        $this->assertSame(330.00, $ventaPos->payload['data']['total']);

        // Assert: L1 pasa de 9 -> 7, mientras L2 se mantiene aislado en 0
        $stockL1 = (int) $this->pdo->query("SELECT stock_actual FROM inventario WHERE local_id = 1 AND variante_id = {$varianteId}")->fetchColumn();
        $stockL2 = (int) $this->pdo->query("SELECT stock_actual FROM inventario WHERE local_id = 2 AND variante_id = {$varianteId}")->fetchColumn();
        $this->assertSame(7, $stockL1);
        $this->assertSame(0, $stockL2);
    }

    public function testCp17BajaProtegidaLogicaConVentasYFisicaSinVentasYRbac(): void
    {
        // Arrange
        $adminToken = $this->login('admin', 'Admin1234!');
        $vendedorToken = $this->login('vendedor1', 'Vendedor1234!');

        // Producto A: tendrá venta real registrada; Producto B: sin ventas
        $prodA = $this->call('POST', '/api/v1/productos', [
            'categoria_id' => 1,
            'marca_id' => 1,
            'codigo_modelo' => 'BAJA-A',
            'nombre' => 'Prenda Con Venta Real',
            'precio_compra' => 50.00,
            'precio_venta' => 110.00,
            'imagenes' => ['https://cdn.machis.pe/baja-a.jpg'],
            'variantes' => [['talla_id' => 1, 'color_id' => 1, 'stock_inicial_l1' => 5, 'stock_inicial_l2' => 5]],
        ], $adminToken);
        $prodB = $this->call('POST', '/api/v1/productos', [
            'categoria_id' => 1,
            'marca_id' => 1,
            'codigo_modelo' => 'BAJA-B',
            'nombre' => 'Prenda Sin Ventas',
            'precio_compra' => 45.00,
            'precio_venta' => 99.00,
            'imagenes' => ['https://cdn.machis.pe/baja-b.jpg'],
            'variantes' => [['talla_id' => 2, 'color_id' => 2, 'stock_inicial_l1' => 3, 'stock_inicial_l2' => 2]],
        ], $adminToken);

        $idA = (int) $prodA->payload['data']['id'];
        $varA = (int) $prodA->payload['data']['variantes'][0]['id'];
        $idB = (int) $prodB->payload['data']['id'];

        // Registrar venta POS real sobre Producto A
        $ventaA = $this->call('POST', '/api/v1/ventas', [
            'items' => [['variante_id' => $varA, 'cantidad' => 1]],
            'pagos' => [['metodo_pago_id' => 1, 'monto' => 110.00, 'monto_recibido' => 110.00]],
        ], $vendedorToken);
        $this->assertSame(201, $ventaA->statusCode);

        // Assert RBAC y 404
        $vendDelete = $this->call('DELETE', '/api/v1/productos/' . $idB, [], $vendedorToken);
        $notFound = $this->call('DELETE', '/api/v1/productos/99999', [], $adminToken);
        $this->assertSame(403, $vendDelete->statusCode);
        $this->assertSame(404, $notFound->statusCode);

        // Act & Assert Producto A (con ventas históricas): forzar_fisico=true -> 409; normal -> DESACTIVACION_LOGICA
        $forzarA = $this->call('DELETE', '/api/v1/productos/' . $idA . '?forzar_fisico=true', [], $adminToken);
        $this->assertSame(409, $forzarA->statusCode);

        $bajaLogicaA = $this->call('DELETE', '/api/v1/productos/' . $idA, [], $adminToken);
        $this->assertSame(200, $bajaLogicaA->statusCode);
        $this->assertSame('DESACTIVACION_LOGICA', $bajaLogicaA->payload['data']['modo']);
        $this->assertSame(0, (int) $this->pdo->query("SELECT activo FROM productos WHERE id = {$idA}")->fetchColumn());
        $this->assertSame(0, (int) $this->pdo->query("SELECT activo FROM variantes_producto WHERE producto_id = {$idA}")->fetchColumn());
        $this->assertGreaterThan(0, (int) $this->pdo->query("SELECT COUNT(*) FROM detalle_ventas WHERE variante_id = {$varA}")->fetchColumn());
        $this->assertSame(404, $this->call('GET', '/api/v1/catalogo/' . $idA)->statusCode);

        // Act & Assert Producto B (sin ventas): ELIMINACION_FISICA limpia en 4 tablas
        $bajaFisicaB = $this->call('DELETE', '/api/v1/productos/' . $idB, [], $adminToken);
        $this->assertSame(200, $bajaFisicaB->statusCode);
        $this->assertSame('ELIMINACION_FISICA', $bajaFisicaB->payload['data']['modo']);
        $this->assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM productos WHERE id = {$idB}")->fetchColumn());
        $this->assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM imagenes_producto WHERE producto_id = {$idB}")->fetchColumn());
        $this->assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM variantes_producto WHERE producto_id = {$idB}")->fetchColumn());

        // Assert auditoría de ambas operaciones
        $acciones = $this->pdo->query("SELECT accion FROM auditoria WHERE entidad = 'productos' ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('PRODUCTO_DESACTIVADO_LOGICO', $acciones);
        $this->assertContains('PRODUCTO_ELIMINADO_FISICO', $acciones);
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

    /**
     * @param array<string, mixed> $body
     */
    private function call(string $method, string $uri, array $body = [], ?string $token = null): JsonResponse
    {
        $this->seq++;
        $parts = explode('?', $uri, 2);
        $query = [];
        if (isset($parts[1])) {
            parse_str($parts[1], $query);
        }
        $headers = $token !== null ? ['authorization' => 'Bearer ' . $token] : [];

        return $this->router->dispatch(new RequestContext(
            'qa-prod-' . $this->seq,
            $method,
            $parts[0],
            array_map('strval', $query),
            $body,
            $headers
        ));
    }
}
