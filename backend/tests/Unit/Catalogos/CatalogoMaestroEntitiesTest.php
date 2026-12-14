<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Catalogos;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sysell\Domain\Catalogos\CatalogoDuplicadoException;
use Sysell\Domain\Catalogos\CatalogoEnUsoException;
use Sysell\Domain\Catalogos\Categoria;
use Sysell\Domain\Catalogos\Color;
use Sysell\Domain\Catalogos\Marca;
use Sysell\Domain\Catalogos\MetodoPago;
use Sysell\Domain\Catalogos\Talla;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryCategoriaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryColorRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryMarcaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryMetodoPagoRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryTallaRepository;

final class CatalogoMaestroEntitiesTest extends TestCase
{
    public function testEntidadesValidanCamposYSerializanCorrectamente(): void
    {
        // Arrange & Act
        $cat = new Categoria(1, '  Camisas  ', '  Camisas de vestir  ');
        $marca = new Marca(1, 'Machis');
        $talla = new Talla(1, 'M');
        $color = new Color(1, 'Azul Marino', '#0f3d5e');
        $metodo = new MetodoPago(1, 'Yape');

        $cat->actualizar('Camisas Formales', null, false);
        $marca->actualizar('Machis Gold', false);
        $talla->actualizar('L', true);
        $color->actualizar('Azul Sastrería', '#0A2B43', true);
        $metodo->actualizar('Plin', true);

        // Assert
        $this->assertSame('Camisas Formales', $cat->toArray()['nombre']);
        $this->assertFalse($cat->estaActivo());
        $this->assertNull($cat->descripcion());
        $this->assertSame('Machis Gold', $marca->toArray()['nombre']);
        $this->assertSame('L', $talla->toArray()['nombre']);
        $this->assertSame('#0A2B43', $color->codigoHex());
        $this->assertSame('#0A2B43', $color->toArray()['codigo_hex']);
        $this->assertSame('Plin', $metodo->toArray()['nombre']);
    }

    public function testColorRechazaCodigoHexInvalido(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Color(1, 'Rojo', 'ZZZZZZ');
    }

    public function testCategoriaRechazaNombreVacio(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Categoria(1, '   ');
    }

    public function testTallaRechazaLongitudMayorA20(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Talla(1, str_repeat('X', 21));
    }

    public function testRepositoriosInMemoryAplicanUnicidadYBloqueoPorUso(): void
    {
        // Arrange
        $catRepo = new InMemoryCategoriaRepository();
        $marcaRepo = new InMemoryMarcaRepository();
        $tallaRepo = new InMemoryTallaRepository();
        $colorRepo = new InMemoryColorRepository();
        $pagoRepo = new InMemoryMetodoPagoRepository();

        // Act
        $c1 = $catRepo->crear(new Categoria(0, 'Pantalones', 'Gabardina'));
        $m1 = $marcaRepo->crear(new Marca(0, 'Dockers'));
        $t1 = $tallaRepo->crear(new Talla(0, '32'));
        $col1 = $colorRepo->crear(new Color(0, 'Beige', '#F5F5DC'));
        $p1 = $pagoRepo->crear(new MetodoPago(0, 'Efectivo'));

        $catRepo->marcarEnUso($c1->id());
        $marcaRepo->marcarEnUso($m1->id());
        $tallaRepo->marcarEnUso($t1->id());
        $colorRepo->marcarEnUso($col1->id());
        $pagoRepo->marcarEnUso($p1->id());

        // Assert CRUD & listado
        $this->assertCount(1, $catRepo->listar(true));
        $this->assertNotNull($marcaRepo->buscarPorId($m1->id()));
        $this->assertNotNull($tallaRepo->buscarPorNombre('32'));
        $this->assertNotNull($colorRepo->buscarPorNombre('beige'));
        $this->assertCount(1, $pagoRepo->listar(true));

        // Assert duplicado -> 409
        try {
            $catRepo->crear(new Categoria(0, 'pantalones'));
            $this->fail('Debió rechazar categoría duplicada');
        } catch (CatalogoDuplicadoException $e) {
            $this->assertSame(409, $e->getCode());
        }

        // Assert en uso -> 409 en las 5 entidades
        foreach ([$catRepo, $marcaRepo, $tallaRepo, $colorRepo, $pagoRepo] as $repo) {
            try {
                $repo->eliminar(1);
                $this->fail('Debió lanzar CatalogoEnUsoException');
            } catch (CatalogoEnUsoException $e) {
                $this->assertSame(409, $e->getCode());
            }
        }
    }
}
