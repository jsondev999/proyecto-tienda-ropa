<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Catalogos;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sysell\Application\Catalogos\GestionCatalogosMaestrosHandler;
use Sysell\Domain\Catalogos\CatalogoDuplicadoException;
use Sysell\Domain\Catalogos\CatalogoEnUsoException;
use Sysell\Domain\Catalogos\CatalogoNoEncontradoException;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryAuditoriaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryCategoriaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryColorRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryLocalRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryMarcaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryMetodoPagoRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryTallaRepository;

final class GestionCatalogosMaestrosHandlerTest extends TestCase
{
    private InMemoryCategoriaRepository $categorias;
    private InMemoryMarcaRepository $marcas;
    private InMemoryTallaRepository $tallas;
    private InMemoryColorRepository $colores;
    private InMemoryMetodoPagoRepository $metodosPago;
    private InMemoryAuditoriaRepository $auditoria;
    private GestionCatalogosMaestrosHandler $handler;

    protected function setUp(): void
    {
        $this->categorias = new InMemoryCategoriaRepository();
        $this->marcas = new InMemoryMarcaRepository();
        $this->tallas = new InMemoryTallaRepository();
        $this->colores = new InMemoryColorRepository();
        $this->metodosPago = new InMemoryMetodoPagoRepository();
        $this->auditoria = new InMemoryAuditoriaRepository();

        $this->handler = new GestionCatalogosMaestrosHandler(
            $this->categorias,
            $this->marcas,
            $this->tallas,
            $this->colores,
            $this->metodosPago,
            new InMemoryLocalRepository(),
            $this->auditoria
        );
    }

    public function testListaLocalesActivosYGestionaLosCincoCatalogos(): void
    {
        // Act
        $locales = $this->handler->listarLocales();
        $cat = $this->handler->crear('categorias', ['nombre' => 'Sacos', 'descripcion' => 'Sacos formales'], 1);
        $marca = $this->handler->crear('marcas', ['nombre' => 'Machi\'s Tailor'], 1);
        $talla = $this->handler->crear('tallas', ['nombre' => 'XL'], 1);
        $color = $this->handler->crear('colores', ['nombre' => 'Grafito', 'codigo_hex' => '#374151'], 1);
        $pago = $this->handler->crear('metodos-pago', ['nombre' => 'Tarjeta Débito'], 1);

        $catUpd = $this->handler->actualizar('categorias', (int) $cat['id'], ['nombre' => 'Sacos & Blazers'], 1);
        $marcaUpd = $this->handler->actualizar('marcas', (int) $marca['id'], ['nombre' => 'Machi\'s Black'], 1);
        $tallaUpd = $this->handler->actualizar('tallas', (int) $talla['id'], ['nombre' => 'XXL'], 1);
        $colorUpd = $this->handler->actualizar('colores', (int) $color['id'], ['nombre' => 'Grafito Oscuro', 'codigo_hex' => '#1F2937'], 1);
        $pagoUpd = $this->handler->actualizar('metodos-pago', (int) $pago['id'], ['nombre' => 'Tarjeta Crédito'], 1);

        // Assert
        $this->assertCount(2, $locales);
        $this->assertSame('Sacos & Blazers', $catUpd['nombre']);
        $this->assertSame('Machi\'s Black', $marcaUpd['nombre']);
        $this->assertSame('XXL', $tallaUpd['nombre']);
        $this->assertSame('#1F2937', $colorUpd['codigo_hex']);
        $this->assertSame('Tarjeta Crédito', $pagoUpd['nombre']);
        $this->assertCount(1, $this->handler->listar('categorias'));
        $this->assertCount(1, $this->handler->listar('colores'));
    }

    public function testRechazaTipoCatalogoInvalidoYHexInvalido(): void
    {
        // Assert tipo inválido
        try {
            $this->handler->listar('inexistente');
            $this->fail('Debió rechazar tipo de catálogo inválido');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('no soportado', $e->getMessage());
        }

        // Assert HEX inválido
        $this->expectException(InvalidArgumentException::class);
        $this->handler->crear('colores', ['nombre' => 'Azul', 'codigo_hex' => 'NO_HEX'], 1);
    }

    public function testRechazaDuplicadoBloqueaBorradoEnUsoYPermiteEliminarLibre(): void
    {
        // Arrange
        $catUsada = $this->handler->crear('categorias', ['nombre' => 'Camisas'], 1);
        $catLibre = $this->handler->crear('categorias', ['nombre' => 'Corbatas'], 1);
        $this->categorias->marcarEnUso((int) $catUsada['id']);

        // Act & Assert: duplicado -> 409
        try {
            $this->handler->crear('categorias', ['nombre' => 'camisas'], 1);
            $this->fail('Debió rechazar duplicado');
        } catch (CatalogoDuplicadoException $e) {
            $this->assertSame(409, $e->getCode());
        }

        // Act & Assert: borrado en uso -> 409
        try {
            $this->handler->eliminar('categorias', (int) $catUsada['id'], 1);
            $this->fail('Debió bloquear borrado en uso');
        } catch (CatalogoEnUsoException $e) {
            $this->assertSame(409, $e->getCode());
        }

        // Act & Assert: borrado libre -> ok, y borrado de inexistente -> 404
        $this->handler->eliminar('categorias', (int) $catLibre['id'], 1);
        $this->assertCount(1, $this->handler->listar('categorias'));

        $this->expectException(CatalogoNoEncontradoException::class);
        $this->handler->eliminar('categorias', 999, 1);
    }
}
