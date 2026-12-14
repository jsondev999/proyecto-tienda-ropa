<?php

declare(strict_types=1);

namespace Sysell\Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;
use Sysell\Domain\Catalogos\CatalogoDuplicadoException;
use Sysell\Domain\Catalogos\CatalogoEnUsoException;
use Sysell\Domain\Catalogos\Categoria;
use Sysell\Domain\Catalogos\Color;
use Sysell\Domain\Catalogos\Marca;
use Sysell\Domain\Catalogos\MetodoPago;
use Sysell\Domain\Catalogos\Talla;
use Sysell\Infrastructure\Persistence\MigrationRunner;
use Sysell\Infrastructure\Persistence\PdoCategoriaRepository;
use Sysell\Infrastructure\Persistence\PdoColorRepository;
use Sysell\Infrastructure\Persistence\PdoMarcaRepository;
use Sysell\Infrastructure\Persistence\PdoMetodoPagoRepository;
use Sysell\Infrastructure\Persistence\PdoTallaRepository;

final class CatalogosMaestrosMigrationIntegrationTest extends TestCase
{
    private PDO $pdo;
    private string $migrationsDir;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->migrationsDir = dirname(__DIR__, 2) . '/database/migrations';
    }

    public function testMigracionesDeCatalogosSonIdempotentesYAlineadasASchemaSql(): void
    {
        // Arrange
        $runner = new MigrationRunner($this->pdo, $this->migrationsDir);

        // Act
        $firstRun = $runner->migrate();
        $secondRun = $runner->migrate();

        $expectedCols = [
            'categorias' => ['id', 'nombre', 'descripcion', 'activo', 'created_at', 'updated_at'],
            'marcas' => ['id', 'nombre', 'activo', 'created_at', 'updated_at'],
            'tallas' => ['id', 'nombre', 'activo', 'created_at', 'updated_at'],
            'colores' => ['id', 'nombre', 'codigo_hex', 'activo', 'created_at', 'updated_at'],
            'metodos_pago' => ['id', 'nombre', 'activo', 'created_at', 'updated_at'],
        ];

        // Assert
        $this->assertSame([
            '0001_create_locales_table.sql',
            '0002_create_usuarios_table.sql',
            '0003_create_categorias_table.sql',
            '0004_create_marcas_table.sql',
            '0005_create_tallas_table.sql',
            '0006_create_colores_table.sql',
            '0007_create_metodos_pago_table.sql',
        ], $firstRun);
        $this->assertSame([], $secondRun);

        foreach ($expectedCols as $table => $cols) {
            $actualCols = array_column(
                $this->pdo->query("PRAGMA table_info({$table})")->fetchAll(PDO::FETCH_ASSOC),
                'name'
            );
            $this->assertSame($cols, $actualCols, "Columnas desalineadas en tabla {$table}");
        }
    }

    public function testRepositoriosPdoCumplenCrudUniqueNombreYOnDeleteRestrict(): void
    {
        // Arrange
        (new MigrationRunner($this->pdo, $this->migrationsDir))->migrate();

        // Tablas hijas mínimas alineadas a schema.sql con ON DELETE RESTRICT para verificar FK
        $this->pdo->exec(
            'CREATE TABLE productos (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                categoria_id INTEGER NOT NULL,
                marca_id INTEGER NOT NULL,
                nombre TEXT NOT NULL,
                FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE RESTRICT,
                FOREIGN KEY (marca_id) REFERENCES marcas(id) ON DELETE RESTRICT
            )'
        );
        $this->pdo->exec(
            'CREATE TABLE variantes_producto (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                producto_id INTEGER NOT NULL,
                talla_id INTEGER NOT NULL,
                color_id INTEGER NOT NULL,
                FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
                FOREIGN KEY (talla_id) REFERENCES tallas(id) ON DELETE RESTRICT,
                FOREIGN KEY (color_id) REFERENCES colores(id) ON DELETE RESTRICT
            )'
        );
        $this->pdo->exec(
            'CREATE TABLE pagos_venta (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                metodo_pago_id INTEGER NOT NULL,
                monto REAL NOT NULL,
                FOREIGN KEY (metodo_pago_id) REFERENCES metodos_pago(id) ON DELETE RESTRICT
            )'
        );

        $catRepo = new PdoCategoriaRepository($this->pdo);
        $marcaRepo = new PdoMarcaRepository($this->pdo);
        $tallaRepo = new PdoTallaRepository($this->pdo);
        $colorRepo = new PdoColorRepository($this->pdo);
        $pagoRepo = new PdoMetodoPagoRepository($this->pdo);

        // Act: crear registros en los 5 catálogos + 1 sin uso para probar eliminación permitida
        $catUsada = $catRepo->crear(new Categoria(0, 'Camisas', 'Camisas formales'));
        $catLibre = $catRepo->crear(new Categoria(0, 'Accesorios', null, false));
        $marcaUsada = $marcaRepo->crear(new Marca(0, 'Machi\'s Collection'));
        $tallaUsada = $tallaRepo->crear(new Talla(0, 'M'));
        $colorUsado = $colorRepo->crear(new Color(0, 'Azul Sastrería', '#0F3D5E'));
        $pagoUsado = $pagoRepo->crear(new MetodoPago(0, 'Efectivo'));

        // Actualizar y consultar los 5 catálogos
        $catUsada->actualizar('Camisas Oxford', 'Algodón peinado', true);
        $catRepo->actualizar($catUsada);
        $marcaUsada->actualizar('Machi\'s Gold', true);
        $marcaRepo->actualizar($marcaUsada);
        $tallaUsada->actualizar('M-SLIM', true);
        $tallaRepo->actualizar($tallaUsada);
        $colorUsado->actualizar('Azul Marino', '#0A2B43', true);
        $colorRepo->actualizar($colorUsado);
        $pagoUsado->actualizar('Efectivo Soles', true);
        $pagoRepo->actualizar($pagoUsado);

        $this->assertSame('Camisas Oxford', $catRepo->buscarPorNombre('Camisas Oxford')?->nombre());
        $this->assertSame('Machi\'s Gold', $marcaRepo->buscarPorNombre('Machi\'s Gold')?->nombre());
        $this->assertSame('M-SLIM', $tallaRepo->buscarPorNombre('M-SLIM')?->nombre());
        $this->assertSame('#0A2B43', $colorRepo->buscarPorNombre('Azul Marino')?->codigoHex());
        $this->assertSame('Efectivo Soles', $pagoRepo->buscarPorNombre('Efectivo Soles')?->nombre());
        $this->assertCount(1, $catRepo->listar(true));
        $this->assertCount(2, $catRepo->listar(false));
        $this->assertCount(1, $marcaRepo->listar(true));
        $this->assertCount(1, $tallaRepo->listar(true));
        $this->assertCount(1, $colorRepo->listar(true));
        $this->assertCount(1, $pagoRepo->listar(true));

        // Vincular en tablas hijas para activar ON DELETE RESTRICT
        $this->pdo->exec(sprintf(
            "INSERT INTO productos (id, categoria_id, marca_id, nombre) VALUES (1, %d, %d, 'Camisa Test')",
            $catUsada->id(),
            $marcaUsada->id()
        ));
        $this->pdo->exec(sprintf(
            'INSERT INTO variantes_producto (id, producto_id, talla_id, color_id) VALUES (1, 1, %d, %d)',
            $tallaUsada->id(),
            $colorUsado->id()
        ));
        $this->pdo->exec(sprintf(
            'INSERT INTO pagos_venta (id, metodo_pago_id, monto) VALUES (1, %d, 129.90)',
            $pagoUsado->id()
        ));

        // Assert: eliminar registro libre funciona
        $catRepo->eliminar($catLibre->id());
        $this->assertNull($catRepo->buscarPorId($catLibre->id()));

        // Assert: UNIQUE(nombre) rechaza duplicados en los 5 catálogos con 409
        $duplicados = [
            static fn () => $catRepo->crear(new Categoria(0, 'Camisas Oxford')),
            static fn () => $marcaRepo->crear(new Marca(0, 'Machi\'s Gold')),
            static fn () => $tallaRepo->crear(new Talla(0, 'M-SLIM')),
            static fn () => $colorRepo->crear(new Color(0, 'Azul Marino', '#0A2B43')),
            static fn () => $pagoRepo->crear(new MetodoPago(0, 'Efectivo Soles')),
        ];
        foreach ($duplicados as $fn) {
            try {
                $fn();
                $this->fail('Debió lanzar CatalogoDuplicadoException');
            } catch (CatalogoDuplicadoException $e) {
                $this->assertSame(409, $e->getCode());
            }
        }

        // Assert: ON DELETE RESTRICT rechaza borrado en uso en las 5 tablas con 409
        $enUso = [
            static fn () => $catRepo->eliminar($catUsada->id()),
            static fn () => $marcaRepo->eliminar($marcaUsada->id()),
            static fn () => $tallaRepo->eliminar($tallaUsada->id()),
            static fn () => $colorRepo->eliminar($colorUsado->id()),
            static fn () => $pagoRepo->eliminar($pagoUsado->id()),
        ];
        foreach ($enUso as $fn) {
            try {
                $fn();
                $this->fail('Debió lanzar CatalogoEnUsoException por ON DELETE RESTRICT');
            } catch (CatalogoEnUsoException $e) {
                $this->assertSame(409, $e->getCode());
            }
        }
    }
}
