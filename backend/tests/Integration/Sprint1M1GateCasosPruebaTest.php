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
 * Compuerta de cierre Milestone M1 — Sprint Review 1 (TSK-05.3 / GitHub #26).
 * Cubre formalmente CP-16 (RF-16) y CP-39 (RF-39) de punta a punta contra PDO + Router.
 */
final class Sprint1M1GateCasosPruebaTest extends TestCase
{
    private PDO $pdo;
    private Router $router;
    private string $logFile;
    private int $seq = 0;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        SqliteSmokeBootstrapper::boot($this->pdo);

        $this->logFile = sys_get_temp_dir() . '/sysell-m1-gate-' . uniqid() . '.log';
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
        $tokens = new SanctumStyleTokenIssuer('m1_gate_cp16_cp39_secret_32_chars');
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
            new RegistrarProductoConVariantesHandler(
                $productosAdmin,
                $categorias,
                $marcas,
                $tallas,
                $colores,
                $auditoria
            ),
            new EliminarProductoProtegidoHandler($productosAdmin, $auditoria),
            $productosAdmin,
            new ActualizarProductoHandler($productosAdmin, $auditoria)
        );
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
    }

    public function testCp16ModificarPrecioPrendaReflejaEnCatalogoPublicoYPosSinFugaDeCosto(): void
    {
        // Arrange: autenticar Admin y Vendedor
        $adminToken = $this->login('admin', 'Admin1234!');
        $vendedorToken = $this->login('vendedor1', 'Vendedor1234!');

        // Act 1: CP-16 — Actualizar precio_venta de prenda existente (#1) preservando SKU y precio_venta > precio_compra
        $upd = $this->req('PUT', '/api/v1/productos/1', [
            'categoria_id' => 1,
            'marca_id' => 1,
            'nombre' => 'Camisa Oxford Slim Fit Edición M1',
            'descripcion' => 'Camisa formal actualizada en Sprint Review 1',
            'precio_compra' => 68.00,
            'precio_venta' => 145.50,
            'activo' => true,
        ], $adminToken);

        // Act 2: Consultar catálogo público (listado y ficha) y registrar venta POS en servidor
        $listado = $this->req('GET', '/api/v1/catalogo');
        $ficha = $this->req('GET', '/api/v1/catalogo/1');
        $venta = $this->req('POST', '/api/v1/ventas', [
            'client_uuid' => 'm1-cp16-venta-0001',
            'descuento' => 0.0,
            'items' => [['variante_id' => 1, 'cantidad' => 2]],
            'pagos' => [['metodo_pago_id' => 1, 'monto' => 291.00, 'monto_recibido' => 300.00]],
        ], $vendedorToken);

        // Assert
        $this->assertSame(200, $upd->statusCode);
        $this->assertSame(145.50, $upd->payload['data']['precio_venta']);
        $this->assertSame('CAM-OXF-01', $upd->payload['data']['codigo_modelo']);

        $this->assertSame(200, $listado->statusCode);
        $this->assertSame(200, $ficha->statusCode);
        $this->assertSame(145.50, $ficha->payload['data']['precio_venta']);
        $this->assertSame('CAM-OXF-AZM-M', $ficha->payload['data']['variantes'][0]['sku']);
        $this->assertStringNotContainsString('precio_compra', (string) json_encode($listado->payload));
        $this->assertStringNotContainsString('precio_compra', (string) json_encode($ficha->payload));

        $this->assertSame(201, $venta->statusCode);
        $this->assertSame(291.00, $venta->payload['data']['total']);
        $this->assertSame(9.00, $venta->payload['data']['vuelto_total']);
    }

    public function testCp39FiltrarPorRangoDePreciosInclusivoYValidarRangoInvalido(): void
    {
        // Arrange: sembrar prendas con límites exactos S/ 45.00, S/ 50.00, S/ 95.00, S/ 120.00 (seed #1=129.90, #2=159.00)
        $adminToken = $this->login('admin', 'Admin1234!');
        $this->crearPrenda($adminToken, 'POL-BAS-01', 'Polo Básico Algodón', 20.00, 45.00, 'BAS');
        $this->crearPrenda($adminToken, 'POL-PIQ-02', 'Polo Piqué Límite Inferior', 25.00, 50.00, 'PIQ');
        $this->crearPrenda($adminToken, 'CAM-LIN-03', 'Camisa Lino Intermedia', 48.00, 95.00, 'LIN');
        $this->crearPrenda($adminToken, 'CHQ-DRI-04', 'Chaqueta Drill Límite Superior', 65.00, 120.00, 'DRI');

        // Act: CP-39 rango exacto S/ 50.00 a S/ 120.00 (inclusivo)
        $enRango = $this->req('GET', '/api/v1/catalogo', [], null, [], [
            'precio_min' => '50',
            'precio_max' => '120',
        ]);
        $soloMin = $this->req('GET', '/api/v1/catalogo', [], null, [], ['precio_min' => '129.90']);
        $soloMax = $this->req('GET', '/api/v1/catalogo', [], null, [], ['precio_max' => '50']);
        $rangoInvertido = $this->req('GET', '/api/v1/catalogo', [], null, [], [
            'precio_min' => '150',
            'precio_max' => '50',
        ]);
        $rangoNegativo = $this->req('GET', '/api/v1/catalogo', [], null, [], ['precio_min' => '-10']);
        $noNumerico = $this->req('GET', '/api/v1/catalogo', [], null, [], ['precio_min' => 'abc']);

        // Assert
        $this->assertSame(200, $enRango->statusCode);
        $preciosEnRango = array_map(
            static fn (array $item): float => (float) $item['precio_venta'],
            $enRango->payload['data']
        );
        $this->assertSame([50.0, 95.0, 120.0], $preciosEnRango);
        $this->assertSame(3, $enRango->payload['meta']['total']);

        $this->assertSame(200, $soloMin->statusCode);
        $this->assertSame(2, $soloMin->payload['meta']['total']); // 129.90 y 159.00

        $this->assertSame(200, $soloMax->statusCode);
        $this->assertSame(2, $soloMax->payload['meta']['total']); // 45.00 y 50.00

        $this->assertSame(422, $rangoInvertido->statusCode);
        $this->assertArrayHasKey('precio_rango', $rangoInvertido->payload['errors']);
        $this->assertSame(422, $rangoNegativo->statusCode);
        $this->assertSame(422, $noNumerico->statusCode);
    }

    private function crearPrenda(
        string $token,
        string $codigoModelo,
        string $nombre,
        float $precioCompra,
        float $precioVenta,
        string $tallaTag
    ): void {
        $res = $this->req('POST', '/api/v1/productos', [
            'categoria_id' => 1,
            'marca_id' => 1,
            'codigo_modelo' => $codigoModelo,
            'nombre' => $nombre,
            'descripcion' => 'Prenda de prueba CP-39',
            'precio_compra' => $precioCompra,
            'precio_venta' => $precioVenta,
            'variantes' => [
                [
                    'talla_id' => 1,
                    'color_id' => 1,
                    'sku' => 'CAM-' . $tallaTag . '-AZM-M',
                    'stock_inicial_l1' => 5,
                    'stock_inicial_l2' => 4,
                ],
            ],
        ], $token);

        $this->assertSame(201, $res->statusCode);
    }

    private function login(string $username, string $password): string
    {
        $res = $this->req('POST', '/api/v1/auth/login', [
            'username' => $username,
            'password' => $password,
            'client_mode' => 'pos_token',
        ]);
        $this->assertSame(200, $res->statusCode);
        return (string) $res->payload['data']['token'];
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $extraHeaders
     * @param array<string, string> $query
     */
    private function req(
        string $method,
        string $path,
        array $body = [],
        ?string $token = null,
        array $extraHeaders = [],
        array $query = []
    ): \Sysell\Presentation\Http\JsonResponse {
        $headers = $extraHeaders;
        if ($token !== null) {
            $headers['authorization'] = 'Bearer ' . $token;
        }
        $this->seq++;
        return $this->router->dispatch(
            new RequestContext('rid-m1-gate-' . $this->seq, $method, $path, $query, $body, $headers)
        );
    }
}
