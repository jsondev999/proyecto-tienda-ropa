<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Productos;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sysell\Application\Productos\ActualizarProductoCommand;
use Sysell\Application\Productos\ActualizarProductoHandler;
use Sysell\Domain\Productos\ProductoNoEncontradoException;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryAuditoriaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryProductoAdminRepository;

/**
 * Pruebas unitarias AAA para ActualizarProductoCommand y ActualizarProductoHandler (TSK-05.1 / RF-16).
 */
final class ActualizarProductoHandlerTest extends TestCase
{
    private InMemoryProductoAdminRepository $productos;
    private InMemoryAuditoriaRepository $auditoria;
    private ActualizarProductoHandler $handler;

    protected function setUp(): void
    {
        $this->productos = new InMemoryProductoAdminRepository();
        $this->auditoria = new InMemoryAuditoriaRepository();
        $this->handler = new ActualizarProductoHandler($this->productos, $this->auditoria);
    }

    public function testActualizaNombrePreciosYEstadoPreservandoCodigoModeloYSkus(): void
    {
        // Arrange
        $registrado = $this->productos->registrarAtomico(
            [
                'categoria_id' => 1,
                'marca_id' => 1,
                'codigo_modelo' => 'CAM-OXF-01',
                'nombre' => 'Camisa Oxford Slim Fit',
                'descripcion' => 'Descripción inicial',
                'precio_compra' => 68.00,
                'precio_venta' => 129.90,
            ],
            ['https://cdn.machis.pe/oxf-1.jpg'],
            [
                ['talla_id' => 1, 'color_id' => 1, 'sku' => 'CAM-OXF01-AZM-M', 'codigo_barras' => null, 'stock_inicial_l1' => 10, 'stock_inicial_l2' => 5],
                ['talla_id' => 2, 'color_id' => 2, 'sku' => 'CAM-OXF01-BLA-L', 'codigo_barras' => null, 'stock_inicial_l1' => 4, 'stock_inicial_l2' => 3],
            ]
        );

        $cmd = new ActualizarProductoCommand(
            (int) $registrado['id'],
            '  Camisa Oxford Slim Fit Premium  ',
            '  Algodón pima peinado 2026  ',
            72.556,
            149.904,
            false,
            1,
            '10.0.0.15'
        );

        // Act
        $actualizado = $this->handler->handle($cmd);

        // Assert: datos modificados y redondeo a 2 decimales
        $this->assertSame('Camisa Oxford Slim Fit Premium', $actualizado['nombre']);
        $this->assertSame('Algodón pima peinado 2026', $actualizado['descripcion']);
        $this->assertSame(72.56, $actualizado['precio_compra']);
        $this->assertSame(149.90, $actualizado['precio_venta']);
        $this->assertFalse($actualizado['activo']);

        // Assert: codigo_modelo y SKUs de variantes permanecen intactos
        $this->assertSame('CAM-OXF-01', $actualizado['codigo_modelo']);
        $this->assertSame(['CAM-OXF01-AZM-M', 'CAM-OXF01-BLA-L'], array_column($actualizado['variantes'], 'sku'));

        // Assert: auditoría estructurada
        $this->assertCount(1, $this->auditoria->eventos);
        $this->assertSame('PRODUCTO_ACTUALIZADO', $this->auditoria->eventos[0]['accion']);
        $this->assertSame(129.90, $this->auditoria->eventos[0]['detalle']['precio_venta_anterior']);
        $this->assertSame(149.90, $this->auditoria->eventos[0]['detalle']['precio_venta_nuevo']);
    }

    public function testMantieneEstadoActivoExistenteCuandoActivoEsNull(): void
    {
        // Arrange
        $registrado = $this->productos->registrarAtomico(
            [
                'categoria_id' => 2,
                'marca_id' => 2,
                'codigo_modelo' => 'PAN-CHI-02',
                'nombre' => 'Pantalón Chino',
                'descripcion' => null,
                'precio_compra' => 80.00,
                'precio_venta' => 150.00,
            ],
            [],
            [['talla_id' => 3, 'color_id' => 3, 'sku' => 'PAN-CHI02-BEI-32', 'codigo_barras' => null, 'stock_inicial_l1' => 6, 'stock_inicial_l2' => 5]]
        );

        // Act
        $actualizado = $this->handler->handle(new ActualizarProductoCommand(
            (int) $registrado['id'],
            'Pantalón Chino Gabardina',
            null,
            82.00,
            159.00,
            null,
            1
        ));

        // Assert
        $this->assertTrue($actualizado['activo']);
        $this->assertNull($actualizado['descripcion']);
        $this->assertSame('PAN-CHI-02', $actualizado['codigo_modelo']);
    }

    /**
     * @param array{nombre: string, compra: float, venta: float} $caso
     */
    #[DataProvider('tarifasONombresInvalidos')]
    public function testRechazaPreciosInvalidosONombresFueraDeRegla(array $caso): void
    {
        // Arrange
        $registrado = $this->productos->registrarAtomico(
            [
                'categoria_id' => 1,
                'marca_id' => 1,
                'codigo_modelo' => 'POL-01',
                'nombre' => 'Polo Pima',
                'descripcion' => null,
                'precio_compra' => 35.00,
                'precio_venta' => 79.00,
            ],
            [],
            [['talla_id' => 1, 'color_id' => 1, 'sku' => 'POL-01-AZM-M', 'codigo_barras' => null, 'stock_inicial_l1' => 5, 'stock_inicial_l2' => 5]]
        );

        // Assert
        $this->expectException(InvalidArgumentException::class);

        // Act
        $this->handler->handle(new ActualizarProductoCommand(
            (int) $registrado['id'],
            $caso['nombre'],
            null,
            $caso['compra'],
            $caso['venta'],
            true,
            1
        ));
    }

    /** @return array<string, array{0: array{nombre: string, compra: float, venta: float}}> */
    public static function tarifasONombresInvalidos(): array
    {
        return [
            'venta menor que compra' => [['nombre' => 'Polo', 'compra' => 80.00, 'venta' => 70.00]],
            'venta igual a compra' => [['nombre' => 'Polo', 'compra' => 80.00, 'venta' => 80.00]],
            'venta igual tras redondeo' => [['nombre' => 'Polo', 'compra' => 80.001, 'venta' => 80.004]],
            'compra cero' => [['nombre' => 'Polo', 'compra' => 0.0, 'venta' => 50.00]],
            'compra negativa' => [['nombre' => 'Polo', 'compra' => -10.0, 'venta' => 50.00]],
            'nombre vacio' => [['nombre' => '   ', 'compra' => 30.00, 'venta' => 60.00]],
            'nombre mayor a 150 caracteres' => [['nombre' => str_repeat('P', 151), 'compra' => 30.00, 'venta' => 60.00]],
        ];
    }

    public function testLanza404SiElProductoNoExiste(): void
    {
        // Assert
        $this->expectException(ProductoNoEncontradoException::class);
        $this->expectExceptionCode(404);

        // Act
        $this->handler->handle(new ActualizarProductoCommand(999, 'Inexistente', null, 50.00, 99.00, true, 1));
    }
}
