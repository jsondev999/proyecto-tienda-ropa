<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Catalogo;

use PHPUnit\Framework\TestCase;
use Sysell\Application\Catalogo\BuscarCatalogoPredictivoHandler;
use Sysell\Application\Catalogo\BuscarCatalogoPredictivoQuery;
use Sysell\Application\Catalogo\ListarCatalogoPublicoHandler;
use Sysell\Application\Catalogo\ListarCatalogoPublicoQuery;
use Sysell\Application\Catalogo\ObtenerFichaPrendaPublicaHandler;
use Sysell\Application\Catalogo\ObtenerFichaPrendaPublicaQuery;
use Sysell\Domain\Catalogo\PrendaPublica;
use Sysell\Domain\Catalogo\VariantePublica;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryCatalogoPublicoRepository;

final class CatalogoPublicoHandlersTest extends TestCase
{
    public function testListadoPublicoExcluyePrecioCompraYFiltrosFuncionan(): void
    {
        // Arrange
        $repo = new InMemoryCatalogoPublicoRepository();
        $handler = new ListarCatalogoPublicoHandler($repo);

        // Act
        $todos = $handler->handle(new ListarCatalogoPublicoQuery(1, 10));
        $soloCamisas = $handler->handle(new ListarCatalogoPublicoQuery(1, 10, 'Camisas', 'M', 'Azul Marino'));

        // Assert
        $this->assertSame(2, $todos['meta']['total']);
        $this->assertCount(1, $soloCamisas['items']);
        $this->assertSame('CAM-OXF-01', $soloCamisas['items'][0]['codigo_modelo']);
        $json = (string) json_encode($todos);
        $this->assertStringNotContainsString('precio_compra', $json);
        $this->assertStringNotContainsString('costo_unitario', $json);
    }

    public function testBusquedaPredictivaYFichaIndividualYEstadosStock(): void
    {
        // Arrange
        $prendas = [
            new PrendaPublica(10, 'POL-01', 'Polo Pima', 'Algodón', 'Polos', 'Machi', 79.0, [], [
                new VariantePublica(10, 'POL-01-NEG-M', 'M', 'Negro', '#000000', 0, 0),
            ]),
            new PrendaPublica(11, 'SAC-02', 'Saco Blazer', 'Lana', 'Ternos', 'Machi', 399.0, [], [
                new VariantePublica(11, 'SAC-02-AZU-L', 'L', 'Azul', '#000080', 2, 1),
            ]),
        ];
        $repo = new InMemoryCatalogoPublicoRepository($prendas);
        $buscar = new BuscarCatalogoPredictivoHandler($repo);
        $ficha = new ObtenerFichaPrendaPublicaHandler($repo);

        // Act
        $resBuscar = $buscar->handle(new BuscarCatalogoPredictivoQuery('pima'));
        $resVacio = $buscar->handle(new BuscarCatalogoPredictivoQuery('   '));
        $resAgotado = $ficha->handle(new ObtenerFichaPrendaPublicaQuery(10));
        $resUltimas = $ficha->handle(new ObtenerFichaPrendaPublicaQuery(11));
        $resInexistente = $ficha->handle(new ObtenerFichaPrendaPublicaQuery(999));

        // Assert
        $this->assertCount(1, $resBuscar['items']);
        $this->assertCount(0, $resVacio['items']);
        $this->assertNotNull($resAgotado);
        $this->assertSame('TEMPORALMENTE_AGOTADO', $resAgotado['estado_stock']);
        $this->assertNotNull($resUltimas);
        $this->assertSame('ULTIMAS_UNIDADES', $resUltimas['estado_stock']);
        $this->assertNull($resInexistente);
    }
}
