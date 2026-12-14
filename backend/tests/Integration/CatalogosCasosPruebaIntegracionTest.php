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

/**
 * Pruebas de integración de Catálogos Maestros (TSK-03.4 / HU-03):
 * CP-26 a CP-34 y CP-74, con validación de códigos HTTP 200 / 201 / 409 / 422 (más 401 / 403 / 404).
 * Se ejercita la pila real Router -> Handler -> repositorios PDO (SQLite) con integridad referencial activa.
 */
final class CatalogosCasosPruebaIntegracionTest extends TestCase
{
    private PDO $pdo;
    private Router $router;
    private string $logFile;
    private string $adminToken;
    private string $vendedorToken;
    private int $seq = 0;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        SqliteSmokeBootstrapper::boot($this->pdo);

        // ON DELETE RESTRICT real sobre categorias/marcas (equivalente a schema.sql) para RF-28.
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
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE RESTRICT,
                FOREIGN KEY (marca_id) REFERENCES marcas(id) ON DELETE RESTRICT
            )'
        );
        $this->pdo->exec(
            "INSERT INTO productos (id, categoria_id, marca_id, codigo_modelo, nombre, precio_compra, precio_venta)
             VALUES (1, 1, 1, 'CAM-OXF-01', 'Camisa Oxford Slim Fit', 68.00, 129.90),
                    (2, 2, 2, 'PAN-CHI-02', 'Pantalón Chino Gabardina', 85.00, 159.00)"
        );

        $this->logFile = sys_get_temp_dir() . '/sysell-cp-catalogos-' . uniqid() . '.log';
        $usuarios = new PdoUsuarioRepository($this->pdo);
        $categorias = new PdoCategoriaRepository($this->pdo);
        $marcas = new PdoMarcaRepository($this->pdo);
        $tallas = new PdoTallaRepository($this->pdo);
        $colores = new PdoColorRepository($this->pdo);
        $metodosPago = new PdoMetodoPagoRepository($this->pdo);
        $locales = new PdoLocalRepository($this->pdo);
        $productosAdmin = new PdoProductoAdminRepository($this->pdo);
        $auditoria = new PdoAuditoriaRepository($this->pdo);
        $hasher = new BcryptPasswordHasher();
        $tokens = new SanctumStyleTokenIssuer('cp_catalogos_suite_secret_32_characters');
        $catalogo = new InMemoryCatalogoPublicoRepository();
        $inventario = new InMemoryInventarioStockRepository();
        $ventas = new InMemoryVentaRepository();
        $health = new InMemoryHealthChecker();

        $this->router = new Router(
            new LoginCommandHandler($usuarios, $hasher, $tokens, $auditoria),
            new LogoutCommandHandler($tokens, $auditoria),
            new ListarCatalogoPublicoHandler($catalogo),
            new BuscarCatalogoPredictivoHandler($catalogo),
            new ObtenerFichaPrendaPublicaHandler($catalogo),
            new RegistrarVentaHandler($ventas, $inventario, $auditoria),
            $tokens,
            static fn (): bool => $health->check(),
            new StructuredJsonLogger($this->logFile),
            new GestionCatalogosMaestrosHandler($categorias, $marcas, $tallas, $colores, $metodosPago, $locales, $auditoria),
            new GestionUsuariosHandler($usuarios, $hasher, $tokens, $auditoria),
            new RegistrarProductoConVariantesHandler($productosAdmin, $categorias, $marcas, $tallas, $colores, $auditoria),
            new EliminarProductoProtegidoHandler($productosAdmin, $auditoria),
            $productosAdmin
        );

        $this->adminToken = $this->login('admin', 'Admin1234!');
        $this->vendedorToken = $this->login('vendedor1', 'Vendedor1234!');
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
    }

    /**
     * CP-26 / RF-26 — Registrar categoría "Bermudas" y verla disponible en el alta de prendas.
     */
    public function testCp26RegistrarCategoriaQuedaDisponibleParaRegistroDePrendas(): void
    {
        // Act
        $creada = $this->call('POST', '/api/v1/catalogos/categorias', ['nombre' => 'Bermudas'], $this->adminToken);
        $categoriaId = (int) $creada->payload['data']['id'];
        $lista = $this->call('GET', '/api/v1/catalogos/categorias', [], $this->adminToken);
        $prenda = $this->call('POST', '/api/v1/productos', $this->prendaBase([
            'categoria_id' => $categoriaId,
            'codigo_modelo' => 'BER-01',
        ]), $this->adminToken);
        $duplicada = $this->call('POST', '/api/v1/catalogos/categorias', ['nombre' => 'Bermudas'], $this->adminToken);

        // Assert
        $this->assertSame(201, $creada->statusCode);
        $this->assertSame('Bermudas', $creada->payload['data']['nombre']);
        $this->assertContains('Bermudas', array_column($lista->payload['data'], 'nombre'));
        $this->assertSame(201, $prenda->statusCode);
        $this->assertStringStartsWith('BER-', (string) $prenda->payload['data']['variantes'][0]['sku']);
        $this->assertSame(409, $duplicada->statusCode);
    }

    /**
     * CP-27 / RF-27 — Modificar categoría sin alterar la relación con las prendas asociadas.
     */
    public function testCp27ModificarCategoriaConservaLaRelacionConSusPrendas(): void
    {
        // Arrange
        $antes = (int) $this->pdo->query('SELECT COUNT(*) FROM productos WHERE categoria_id = 1')->fetchColumn();

        // Act
        $res = $this->call('PUT', '/api/v1/catalogos/categorias/1', ['nombre' => 'Camisas Formales'], $this->adminToken);
        $despues = (int) $this->pdo->query('SELECT COUNT(*) FROM productos WHERE categoria_id = 1')->fetchColumn();
        $nombreBd = (string) $this->pdo->query('SELECT nombre FROM categorias WHERE id = 1')->fetchColumn();

        // Assert
        $this->assertSame(200, $res->statusCode);
        $this->assertSame('Camisas Formales', $res->payload['data']['nombre']);
        $this->assertSame('Camisas Formales', $nombreBd);
        $this->assertSame(1, $antes);
        $this->assertSame($antes, $despues);
    }

    /**
     * CP-28 / RF-28 — Eliminar categoría con prendas asociadas queda bloqueado (409) y sin pérdida de datos.
     */
    public function testCp28EliminarCategoriaEnUsoEsBloqueadoYLibreSeElimina(): void
    {
        // Act
        $enUso = $this->call('DELETE', '/api/v1/catalogos/categorias/1', [], $this->adminToken);
        $marcaEnUso = $this->call('DELETE', '/api/v1/catalogos/marcas/1', [], $this->adminToken);
        $libre = $this->call('POST', '/api/v1/catalogos/categorias', ['nombre' => 'Chalecos'], $this->adminToken);
        $eliminada = $this->call('DELETE', '/api/v1/catalogos/categorias/' . (int) $libre->payload['data']['id'], [], $this->adminToken);
        $inexistente = $this->call('DELETE', '/api/v1/catalogos/categorias/9999', [], $this->adminToken);
        $comoVendedor = $this->call('DELETE', '/api/v1/catalogos/categorias/1', [], $this->vendedorToken);

        // Assert
        $this->assertSame(409, $enUso->statusCode);
        $this->assertSame(409, $marcaEnUso->statusCode);
        $this->assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM categorias WHERE id = 1')->fetchColumn());
        $this->assertSame(200, $eliminada->statusCode);
        $this->assertSame(404, $inexistente->statusCode);
        $this->assertSame(403, $comoVendedor->statusCode);
    }

    /**
     * CP-29 / RF-29 — Registrar talla numérica "34" disponible en el selector de prendas.
     */
    public function testCp29RegistrarTallaNumericaQuedaDisponibleEnPrendas(): void
    {
        // Act
        $creada = $this->call('POST', '/api/v1/catalogos/tallas', ['nombre' => '34'], $this->adminToken);
        $tallaId = (int) $creada->payload['data']['id'];
        $prenda = $this->call('POST', '/api/v1/productos', $this->prendaBase([
            'codigo_modelo' => 'TAL-34',
            'variantes' => [['talla_id' => $tallaId, 'color_id' => 1, 'stock_inicial_l1' => 3, 'stock_inicial_l2' => 2]],
        ]), $this->adminToken);

        // Assert
        $this->assertSame(201, $creada->statusCode);
        $this->assertSame('34', $creada->payload['data']['nombre']);
        $this->assertSame(201, $prenda->statusCode);
        $this->assertStringEndsWith('-34', (string) $prenda->payload['data']['variantes'][0]['sku']);
    }

    /**
     * CP-30 / RF-30 — Modificar talla; duplicado (409) y vacío (422) rechazados.
     */
    public function testCp30ModificarTallaActualizaElMaestroYRechazaDuplicadoYVacio(): void
    {
        // Arrange
        $tallaId = (int) $this->call('POST', '/api/v1/catalogos/tallas', ['nombre' => '34'], $this->adminToken)->payload['data']['id'];

        // Act
        $ok = $this->call('PUT', '/api/v1/catalogos/tallas/' . $tallaId, ['nombre' => '36'], $this->adminToken);
        $dup = $this->call('PUT', '/api/v1/catalogos/tallas/' . $tallaId, ['nombre' => 'M'], $this->adminToken);
        $vacio = $this->call('PUT', '/api/v1/catalogos/tallas/' . $tallaId, ['nombre' => '   '], $this->adminToken);
        $largo = $this->call('PUT', '/api/v1/catalogos/tallas/' . $tallaId, ['nombre' => str_repeat('X', 21)], $this->adminToken);
        $noExiste = $this->call('PUT', '/api/v1/catalogos/tallas/9999', ['nombre' => 'ZZ'], $this->adminToken);

        // Assert
        $this->assertSame(200, $ok->statusCode);
        $this->assertSame('36', (string) $this->pdo->query("SELECT nombre FROM tallas WHERE id = {$tallaId}")->fetchColumn());
        $this->assertSame(409, $dup->statusCode);
        $this->assertSame(422, $vacio->statusCode);
        $this->assertSame(422, $largo->statusCode);
        $this->assertSame(404, $noExiste->statusCode);
    }

    /**
     * CP-31 / RF-31 — Registrar color "Vino" #5E1914 con muestra HEX y verificarlo en una prenda.
     */
    public function testCp31RegistrarColorConHexQuedaVerificableEnPrenda(): void
    {
        // Act
        $creado = $this->call('POST', '/api/v1/catalogos/colores', ['nombre' => 'Vino', 'codigo_hex' => '#5e1914'], $this->adminToken);
        $colorId = (int) $creado->payload['data']['id'];
        $prenda = $this->call('POST', '/api/v1/productos', $this->prendaBase([
            'codigo_modelo' => 'VIN-01',
            'variantes' => [['talla_id' => 1, 'color_id' => $colorId, 'stock_inicial_l1' => 1, 'stock_inicial_l2' => 1]],
        ]), $this->adminToken);
        $hexInvalido = $this->call('POST', '/api/v1/catalogos/colores', ['nombre' => 'Raro', 'codigo_hex' => '5E1914'], $this->adminToken);

        // Assert
        $this->assertSame(201, $creado->statusCode);
        $this->assertSame('#5E1914', $creado->payload['data']['codigo_hex']);
        $this->assertSame(201, $prenda->statusCode);
        $this->assertStringEndsWith('-VIN-M', (string) $prenda->payload['data']['variantes'][0]['sku']);
        $this->assertSame(422, $hexInvalido->statusCode);
    }

    /**
     * CP-32 / RF-32 — Modificar nombre y código HEX de un color; HEX inválido rechazado (422).
     */
    public function testCp32ModificarColorPersisteNombreYHexYRechazaHexInvalido(): void
    {
        // Arrange
        $colorId = (int) $this->call('POST', '/api/v1/catalogos/colores', ['nombre' => 'Vino', 'codigo_hex' => '#5E1914'], $this->adminToken)->payload['data']['id'];

        // Act
        $ok = $this->call('PUT', '/api/v1/catalogos/colores/' . $colorId, ['nombre' => 'Vino Tinto', 'codigo_hex' => '#6B1D2F'], $this->adminToken);
        $malo = $this->call('PUT', '/api/v1/catalogos/colores/' . $colorId, ['nombre' => 'Vino Tinto', 'codigo_hex' => '#GGGGGG'], $this->adminToken);
        $fila = $this->pdo->query("SELECT nombre, codigo_hex FROM colores WHERE id = {$colorId}")->fetch(PDO::FETCH_ASSOC);

        // Assert
        $this->assertSame(200, $ok->statusCode);
        $this->assertSame('Vino Tinto', $fila['nombre']);
        $this->assertSame('#6B1D2F', strtoupper((string) $fila['codigo_hex']));
        $this->assertSame(422, $malo->statusCode);
    }

    /**
     * CP-33 / RF-33 — Registrar marca y verla en el selector. La semilla ya incluye "Dockers",
     * por lo que además se valida que re-registrarla responde 409 (UNIQUE) sin crear duplicados.
     */
    public function testCp33RegistrarMarcaQuedaEnElSelectorYRechazaDuplicadoDockers(): void
    {
        // Act
        $nueva = $this->call('POST', '/api/v1/catalogos/marcas', ['nombre' => 'Boston'], $this->adminToken);
        $selector = $this->call('GET', '/api/v1/catalogos/marcas', [], $this->vendedorToken);
        $duplicada = $this->call('POST', '/api/v1/catalogos/marcas', ['nombre' => 'Dockers'], $this->adminToken);
        $prenda = $this->call('POST', '/api/v1/productos', $this->prendaBase([
            'marca_id' => (int) $nueva->payload['data']['id'],
            'codigo_modelo' => 'BOS-01',
        ]), $this->adminToken);

        // Assert
        $this->assertSame(201, $nueva->statusCode);
        $this->assertSame(200, $selector->statusCode);
        $this->assertContains('Boston', array_column($selector->payload['data'], 'nombre'));
        $this->assertSame(409, $duplicada->statusCode);
        $this->assertSame(1, (int) $this->pdo->query("SELECT COUNT(*) FROM marcas WHERE nombre = 'Dockers'")->fetchColumn());
        $this->assertSame(201, $prenda->statusCode);
    }

    /**
     * CP-34 / RF-34 — Modificar la denominación de una marca.
     */
    public function testCp34ModificarMarcaActualizaLaDenominacion(): void
    {
        // Act
        $ok = $this->call('PUT', '/api/v1/catalogos/marcas/2', ['nombre' => 'Dockers Premium'], $this->adminToken);
        $lista = $this->call('GET', '/api/v1/catalogos/marcas', [], $this->adminToken);
        $vacio = $this->call('PUT', '/api/v1/catalogos/marcas/2', ['nombre' => ''], $this->adminToken);

        // Assert
        $this->assertSame(200, $ok->statusCode);
        $this->assertSame('Dockers Premium', $ok->payload['data']['nombre']);
        $this->assertContains('Dockers Premium', array_column($lista->payload['data'], 'nombre'));
        $this->assertSame(422, $vacio->statusCode);
    }

    /**
     * CP-74 / RF-74 — El 100 % de los atributos maestros son listas cerradas: el alta de prendas
     * rechaza texto libre, identificadores inexistentes o ítems inactivos con HTTP 422.
     */
    public function testCp74RegistroDePrendaRechazaTextoLibreEItemsFueraDelCatalogoCerrado(): void
    {
        // Act: texto libre en talla/color (casteo a 0 -> no existe en el maestro)
        $tallaLibre = $this->call('POST', '/api/v1/productos', $this->prendaBase([
            'codigo_modelo' => 'LIB-01',
            'variantes' => [['talla_id' => 'XXL', 'color_id' => 1]],
        ]), $this->adminToken);
        $colorLibre = $this->call('POST', '/api/v1/productos', $this->prendaBase([
            'codigo_modelo' => 'LIB-02',
            'variantes' => [['talla_id' => 1, 'color_id' => 'rojo fuerte']],
        ]), $this->adminToken);
        $categoriaInexistente = $this->call('POST', '/api/v1/productos', $this->prendaBase([
            'codigo_modelo' => 'LIB-03',
            'categoria_id' => 9999,
        ]), $this->adminToken);

        // Act: talla desactivada deja de ser seleccionable
        $this->call('PUT', '/api/v1/catalogos/tallas/1', ['nombre' => 'M', 'activo' => false], $this->adminToken);
        $tallaInactiva = $this->call('POST', '/api/v1/productos', $this->prendaBase(['codigo_modelo' => 'LIB-04']), $this->adminToken);

        // Act: tipo de catálogo fuera del conjunto cerrado
        $tipoLibre = $this->call('GET', '/api/v1/catalogos/texto-libre', [], $this->adminToken);

        // Assert
        $this->assertSame(422, $tallaLibre->statusCode);
        $this->assertSame(422, $colorLibre->statusCode);
        $this->assertSame(422, $categoriaInexistente->statusCode);
        $this->assertSame(422, $tallaInactiva->statusCode);
        $this->assertSame(422, $tipoLibre->statusCode);
        $this->assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM productos WHERE codigo_modelo LIKE 'LIB-%'")->fetchColumn());
    }

    /**
     * Matriz transversal de seguridad y códigos de estado de los endpoints de catálogos.
     */
    public function testAutenticacionYRbacDeCatalogosMaestros(): void
    {
        // Act
        $sinToken = $this->call('GET', '/api/v1/catalogos/tallas', [], null);
        $localesSinToken = $this->call('GET', '/api/v1/locales', [], null);
        $localesAdmin = $this->call('GET', '/api/v1/locales', [], $this->adminToken);
        $localesVendedor = $this->call('GET', '/api/v1/locales', [], $this->vendedorToken);
        $vendedorLee = $this->call('GET', '/api/v1/catalogos/tallas', [], $this->vendedorToken);
        $vendedorCrea = $this->call('POST', '/api/v1/catalogos/tallas', ['nombre' => 'XS'], $this->vendedorToken);
        $vendedorEdita = $this->call('PUT', '/api/v1/catalogos/tallas/1', ['nombre' => 'XS'], $this->vendedorToken);

        // Assert
        $this->assertSame(401, $sinToken->statusCode);
        $this->assertSame(401, $localesSinToken->statusCode);
        $this->assertSame(200, $localesAdmin->statusCode);
        $this->assertSame(200, $localesVendedor->statusCode);
        $this->assertCount(2, $localesVendedor->payload['data']);
        $this->assertSame(200, $vendedorLee->statusCode);
        $this->assertSame(403, $vendedorCrea->statusCode);
        $this->assertSame(403, $vendedorEdita->statusCode);
        $this->assertSame('M', (string) $this->pdo->query('SELECT nombre FROM tallas WHERE id = 1')->fetchColumn());
    }

    /**
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    private function prendaBase(array $override = []): array
    {
        return array_merge([
            'categoria_id' => 1,
            'marca_id' => 1,
            'codigo_modelo' => 'GEN-01',
            'nombre' => 'Prenda de Prueba CP',
            'precio_compra' => 40.00,
            'precio_venta' => 89.00,
            'imagenes' => ['https://cdn.machis.pe/prueba-cp.jpg'],
            'variantes' => [['talla_id' => 1, 'color_id' => 1, 'stock_inicial_l1' => 2, 'stock_inicial_l2' => 2]],
        ], $override);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function call(string $method, string $path, array $body = [], ?string $token = null): \Sysell\Presentation\Http\JsonResponse
    {
        $headers = $token !== null ? ['authorization' => 'Bearer ' . $token] : [];

        return $this->router->dispatch(new RequestContext('cp-' . (++$this->seq), $method, $path, [], $body, $headers));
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
