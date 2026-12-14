<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Productos;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sysell\Application\Productos\EliminarProductoProtegidoHandler;
use Sysell\Application\Productos\RegistrarProductoConVariantesCommand;
use Sysell\Application\Productos\RegistrarProductoConVariantesHandler;
use Sysell\Domain\Catalogos\Categoria;
use Sysell\Domain\Catalogos\Color;
use Sysell\Domain\Catalogos\Marca;
use Sysell\Domain\Catalogos\Talla;
use Sysell\Domain\Productos\ProductoConVentasHistoricasException;
use Sysell\Domain\Productos\ProductoDuplicadoException;
use Sysell\Domain\Productos\ProductoNoEncontradoException;
use Sysell\Domain\Productos\VarianteRegistroInput;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryAuditoriaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryCategoriaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryColorRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryMarcaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryProductoAdminRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryTallaRepository;

final class RegistrarProductoConVariantesHandlerTest extends TestCase
{
    private InMemoryProductoAdminRepository $productos;
    private InMemoryCategoriaRepository $categorias;
    private InMemoryMarcaRepository $marcas;
    private InMemoryTallaRepository $tallas;
    private InMemoryColorRepository $colores;
    private InMemoryAuditoriaRepository $auditoria;
    private RegistrarProductoConVariantesHandler $registrar;
    private EliminarProductoProtegidoHandler $eliminar;

    protected function setUp(): void
    {
        $this->productos = new InMemoryProductoAdminRepository();
        $this->categorias = new InMemoryCategoriaRepository();
        $this->marcas = new InMemoryMarcaRepository();
        $this->tallas = new InMemoryTallaRepository();
        $this->colores = new InMemoryColorRepository();
        $this->auditoria = new InMemoryAuditoriaRepository();

        $this->categorias->crear(new Categoria(1, 'Camisas'));
        $this->marcas->crear(new Marca(1, 'Machi\'s Collection'));
        $this->tallas->crear(new Talla(1, 'M'));
        $this->tallas->crear(new Talla(2, 'L'));
        $this->colores->crear(new Color(1, 'Azul', '#0F3D5E'));

        $this->registrar = new RegistrarProductoConVariantesHandler(
            $this->productos,
            $this->categorias,
            $this->marcas,
            $this->tallas,
            $this->colores,
            $this->auditoria
        );
        $this->eliminar = new EliminarProductoProtegidoHandler($this->productos, $this->auditoria);
    }

    public function testRegistraPrendaConGaleriaHdVariantesSkuAutomaticoYStockInicial(): void
    {
        // Act
        $creado = $this->registrar->handle(new RegistrarProductoConVariantesCommand(
            1,
            1,
            'oxf-04',
            'Camisa Oxford Slim Fit',
            'Algodón peinado',
            48.00,
            95.00,
            ['https://cdn.machis.pe/oxf04-front.jpg', 'https://cdn.machis.pe/oxf04-back.jpg'],
            [
                new VarianteRegistroInput(1, 1, null, '775000111001', 6, 4),
                new VarianteRegistroInput(2, 1, null, null, 3, 5),
            ],
            1,
            '192.168.1.10'
        ));

        // Assert
        $this->assertSame('OXF-04', $creado['codigo_modelo']);
        $this->assertCount(2, $creado['imagenes']);
        $this->assertSame(0, $creado['imagenes'][0]['orden']);
        $this->assertSame(1, $creado['imagenes'][1]['orden']);
        $this->assertCount(2, $creado['variantes']);
        $this->assertSame('CAM-OXF04-AZU-M', $creado['variantes'][0]['sku']);
        $this->assertSame('CAM-OXF04-AZU-L', $creado['variantes'][1]['sku']);
        $this->assertSame(6, $creado['variantes'][0]['stock_inicial_l1']);
        $this->assertSame(5, $creado['variantes'][1]['stock_inicial_l2']);
        $this->assertCount(1, $this->auditoria->eventos);
    }

    public function testRechazaCatalogoInexistentePrecioVentaMenorOIgualYDuplicados(): void
    {
        // Assert categoría inexistente (RF-74)
        try {
            $this->registrar->handle(new RegistrarProductoConVariantesCommand(
                99,
                1,
                'M01',
                'Prenda X',
                null,
                50.0,
                90.0,
                [],
                [new VarianteRegistroInput(1, 1)],
                1
            ));
            $this->fail('Debió rechazar categoría inexistente');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('RF-74', $e->getMessage());
        }

        // Assert precio_venta <= precio_compra
        try {
            $this->registrar->handle(new RegistrarProductoConVariantesCommand(
                1,
                1,
                'M01',
                'Prenda X',
                null,
                90.0,
                90.0,
                [],
                [new VarianteRegistroInput(1, 1)],
                1
            ));
            $this->fail('Debió rechazar precio_venta <= precio_compra');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('precio de venta', $e->getMessage());
        }

        // Assert duplicado de codigo_modelo -> 409
        $this->registrar->handle(new RegistrarProductoConVariantesCommand(
            1,
            1,
            'UNICO-01',
            'Prenda 1',
            null,
            50.0,
            90.0,
            [],
            [new VarianteRegistroInput(1, 1)],
            1
        ));

        $this->expectException(ProductoDuplicadoException::class);
        $this->registrar->handle(new RegistrarProductoConVariantesCommand(
            1,
            1,
            'UNICO-01',
            'Prenda 2',
            null,
            50.0,
            90.0,
            [],
            [new VarianteRegistroInput(2, 1)],
            1
        ));
    }

    public function testBajaProtegidaDesactivaSiTieneVentasYEliminaFisicamenteSiNoTiene(): void
    {
        // Arrange
        $conVentas = $this->registrar->handle(new RegistrarProductoConVariantesCommand(
            1,
            1,
            'CV-01',
            'Prenda Con Ventas',
            null,
            40.0,
            80.0,
            [],
            [new VarianteRegistroInput(1, 1)],
            1
        ));
        $sinVentas = $this->registrar->handle(new RegistrarProductoConVariantesCommand(
            1,
            1,
            'SV-01',
            'Prenda Sin Ventas',
            null,
            40.0,
            80.0,
            [],
            [new VarianteRegistroInput(2, 1)],
            1
        ));
        $this->productos->marcarConVentasHistoricas((int) $conVentas['id']);

        // Act & Assert: forzar físico con ventas -> 409
        try {
            $this->eliminar->handle((int) $conVentas['id'], true, 1);
            $this->fail('Debió rechazar borrado físico de prenda con ventas');
        } catch (ProductoConVentasHistoricasException $e) {
            $this->assertSame(409, $e->getCode());
        }

        // Act: baja protegida sin forzar -> desactivación lógica
        $resLogico = $this->eliminar->handle((int) $conVentas['id'], false, 1);
        $this->assertSame('DESACTIVACION_LOGICA', $resLogico['modo']);
        $this->assertFalse($this->productos->buscarPorId((int) $conVentas['id'])['activo']);

        // Act: sin ventas -> eliminación física
        $resFisico = $this->eliminar->handle((int) $sinVentas['id'], false, 1);
        $this->assertSame('ELIMINACION_FISICA', $resFisico['modo']);
        $this->assertNull($this->productos->buscarPorId((int) $sinVentas['id']));

        $this->expectException(ProductoNoEncontradoException::class);
        $this->eliminar->handle(999, false, 1);
    }
}
