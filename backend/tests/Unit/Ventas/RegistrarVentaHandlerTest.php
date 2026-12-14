<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Ventas;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sysell\Application\Ventas\RegistrarVentaCommand;
use Sysell\Application\Ventas\RegistrarVentaHandler;
use Sysell\Domain\Ventas\ItemVentaInput;
use Sysell\Domain\Ventas\PagoDeclarativoInput;
use Sysell\Domain\Ventas\PagoInconsistenteException;
use Sysell\Domain\Ventas\StockInsuficienteException;
use Sysell\Domain\Ventas\Venta;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryAuditoriaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryInventarioStockRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryVentaRepository;

final class RegistrarVentaHandlerTest extends TestCase
{
    private InMemoryVentaRepository $ventas;
    private InMemoryInventarioStockRepository $inventario;
    private InMemoryAuditoriaRepository $auditoria;
    private RegistrarVentaHandler $handler;

    protected function setUp(): void
    {
        $this->ventas = new InMemoryVentaRepository();
        $this->inventario = new InMemoryInventarioStockRepository();
        $this->auditoria = new InMemoryAuditoriaRepository();
        $this->handler = new RegistrarVentaHandler($this->ventas, $this->inventario, $this->auditoria);
    }

    public function testCalculaTotalEnServidorConPagoMixtoVueltoYTicketInterno(): void
    {
        // Arrange: Variante 1 cuesta 129.90 en servidor; 2 unidades = 259.80 - 9.80 desc = 250.00
        $cmd = new RegistrarVentaCommand(
            1,
            2,
            'a1b2c3d4-1111-4111-8111-111111111111',
            9.80,
            [new ItemVentaInput(1, 2)],
            [
                new PagoDeclarativoInput(1, 150.00, 200.00, null),
                new PagoDeclarativoInput(2, 100.00, null, 'YAPE-987654'),
            ],
            '192.168.1.20'
        );

        // Act
        $venta = $this->handler->handle($cmd);
        $stockRestante = $this->inventario->obtenerVarianteParaVentaBloqueada(1, 1);

        // Assert
        $this->assertSame(259.80, $venta->subtotal);
        $this->assertSame(9.80, $venta->descuento);
        $this->assertSame(250.00, $venta->total);
        $this->assertSame(50.00, $venta->vueltoTotal);
        $this->assertStringStartsWith('TICK-L1-', $venta->numeroTicket);
        $this->assertSame(Venta::LEYENDA_TICKET_INTERNO, $venta->toArray()['leyenda_ticket']);
        $this->assertSame(10, $stockRestante['stock_actual']);
        $this->assertCount(1, $this->auditoria->eventos);
    }

    public function testIdempotenciaPorClientUuidNoDescuentaStockDosVeces(): void
    {
        // Arrange
        $uuid = 'b2c3d4e5-2222-4222-8222-222222222222';
        $cmd = new RegistrarVentaCommand(
            1,
            2,
            $uuid,
            0.0,
            [new ItemVentaInput(1, 3)],
            [new PagoDeclarativoInput(2, 389.70, null, 'YAPE-01')]
        );

        // Act
        $primera = $this->handler->handle($cmd);
        $segunda = $this->handler->handle($cmd);
        $stock = $this->inventario->obtenerVarianteParaVentaBloqueada(1, 1);

        // Assert
        $this->assertSame($primera->id, $segunda->id);
        $this->assertSame($primera->numeroTicket, $segunda->numeroTicket);
        $this->assertSame(9, $stock['stock_actual']);
    }

    public function testRechazaStockInsuficienteYVarianteInexistenteCon409(): void
    {
        // Arrange
        $cmdSinStock = new RegistrarVentaCommand(
            1,
            2,
            null,
            0.0,
            [new ItemVentaInput(1, 50)],
            [new PagoDeclarativoInput(1, 6495.00)]
        );

        // Act & Assert
        try {
            $this->handler->handle($cmdSinStock);
            $this->fail('Debió lanzar StockInsuficienteException');
        } catch (StockInsuficienteException $e) {
            $this->assertSame(409, $e->getCode());
        }

        // Variante inexistente en local
        $this->expectException(StockInsuficienteException::class);
        $this->handler->handle(new RegistrarVentaCommand(
            1,
            2,
            null,
            0.0,
            [new ItemVentaInput(999, 1)],
            [new PagoDeclarativoInput(1, 100.00)]
        ));
    }

    public function testRechazaPagosDescuadradosYValidacionesBasicas(): void
    {
        // Arrange & Act & Assert: pago insuficiente vs total
        try {
            $this->handler->handle(new RegistrarVentaCommand(
                1,
                2,
                null,
                0.0,
                [new ItemVentaInput(1, 1)],
                [new PagoDeclarativoInput(1, 100.00)]
            ));
            $this->fail('Debió fallar pago descuadrado');
        } catch (PagoInconsistenteException $e) {
            $this->assertSame(422, $e->getCode());
        }

        // Monto recibido menor al monto aplicado
        try {
            $this->handler->handle(new RegistrarVentaCommand(
                1,
                2,
                null,
                0.0,
                [new ItemVentaInput(1, 1)],
                [new PagoDeclarativoInput(1, 129.90, 50.00)]
            ));
            $this->fail('Debió fallar monto recibido menor');
        } catch (PagoInconsistenteException $e) {
            $this->assertSame(422, $e->getCode());
        }

        // Descuento mayor al subtotal
        try {
            $this->handler->handle(new RegistrarVentaCommand(
                1,
                2,
                null,
                500.00,
                [new ItemVentaInput(1, 1)],
                [new PagoDeclarativoInput(1, 1.00)]
            ));
            $this->fail('Debió fallar descuento > subtotal');
        } catch (PagoInconsistenteException $e) {
            $this->assertSame(422, $e->getCode());
        }

        // Ítems vacíos
        $this->expectException(InvalidArgumentException::class);
        $this->handler->handle(new RegistrarVentaCommand(1, 2, null, 0.0, [], [new PagoDeclarativoInput(1, 10.0)]));
    }
}
