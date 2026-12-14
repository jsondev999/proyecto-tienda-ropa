<?php

declare(strict_types=1);

namespace Sysell\Application\Ventas;

use InvalidArgumentException;
use Sysell\Domain\Auditoria\AuditoriaRepositoryInterface;
use Sysell\Domain\Ventas\InventarioStockRepositoryInterface;
use Sysell\Domain\Ventas\PagoInconsistenteException;
use Sysell\Domain\Ventas\StockInsuficienteException;
use Sysell\Domain\Ventas\Venta;
use Sysell\Domain\Ventas\VentaRepositoryInterface;

final class RegistrarVentaHandler
{
    public function __construct(
        private readonly VentaRepositoryInterface $ventas,
        private readonly InventarioStockRepositoryInterface $inventario,
        private readonly AuditoriaRepositoryInterface $auditoria
    ) {
    }

    public function handle(RegistrarVentaCommand $command): Venta
    {
        if ($command->items === []) {
            throw new InvalidArgumentException('La venta debe incluir al menos un ítem.');
        }
        if ($command->pagos === []) {
            throw new InvalidArgumentException('La venta debe incluir al menos un pago declarativo.');
        }
        if ($command->descuento < 0) {
            throw new InvalidArgumentException('El descuento no puede ser negativo.');
        }

        // Idempotencia offline por client_uuid (RF-55 / CP-NF-10)
        if ($command->clientUuid !== null && $command->clientUuid !== '') {
            $existente = $this->ventas->buscarPorClientUuid($command->clientUuid);
            if ($existente !== null) {
                return $existente;
            }
        }

        return $this->ventas->runInTransaction(function () use ($command): Venta {
            if ($command->clientUuid !== null && $command->clientUuid !== '') {
                $existente = $this->ventas->buscarPorClientUuid($command->clientUuid);
                if ($existente !== null) {
                    return $existente;
                }
            }

            $subtotal = 0.0;
            $lineas = [];

            foreach ($command->items as $item) {
                if ($item->cantidad <= 0) {
                    throw new InvalidArgumentException('La cantidad por ítem debe ser mayor a cero.');
                }

                // Siempre lee precio_venta y precio_compra desde servidor (OWASP API3)
                $registro = $this->inventario->obtenerVarianteParaVentaBloqueada(
                    $command->localId,
                    $item->varianteId
                );
                if ($registro === null) {
                    throw new StockInsuficienteException(
                        sprintf('La variante %d no tiene existencia habilitada en el local %d.', $item->varianteId, $command->localId)
                    );
                }

                if ($registro['stock_actual'] < $item->cantidad) {
                    throw new StockInsuficienteException(
                        sprintf(
                            'Stock insuficiente para SKU %s (disponible: %d, solicitado: %d).',
                            $registro['sku'],
                            $registro['stock_actual'],
                            $item->cantidad
                        )
                    );
                }

                $precioUnitario = round((float) $registro['precio_venta'], 2);
                $costoUnitario = round((float) $registro['precio_compra'], 2);
                $lineaSubtotal = round($precioUnitario * $item->cantidad, 2);
                $subtotal = round($subtotal + $lineaSubtotal, 2);

                $lineas[] = [
                    'variante_id' => $item->varianteId,
                    'cantidad' => $item->cantidad,
                    'precio_unitario' => $precioUnitario,
                    'costo_unitario' => $costoUnitario,
                    'subtotal' => $lineaSubtotal,
                ];
            }

            $descuento = round($command->descuento, 2);
            if ($descuento > $subtotal) {
                throw new PagoInconsistenteException('El descuento no puede exceder el subtotal de la venta.');
            }

            $total = round($subtotal - $descuento, 2);
            $sumaPagos = 0.0;
            $vueltoTotal = 0.0;
            $pagosPersistir = [];

            foreach ($command->pagos as $pago) {
                if ($pago->monto <= 0) {
                    throw new PagoInconsistenteException('Cada medio de pago declarativo debe tener monto positivo.');
                }

                $monto = round($pago->monto, 2);
                $montoRecibido = $pago->montoRecibido !== null ? round($pago->montoRecibido, 2) : null;
                $vuelto = 0.0;

                if ($montoRecibido !== null) {
                    if ($montoRecibido + 0.001 < $monto) {
                        throw new PagoInconsistenteException('El monto recibido en efectivo no puede ser menor al monto aplicado.');
                    }
                    $vuelto = round(max(0.0, $montoRecibido - $monto), 2);
                }

                $sumaPagos = round($sumaPagos + $monto, 2);
                $vueltoTotal = round($vueltoTotal + $vuelto, 2);
                $pagosPersistir[] = [
                    'metodo_pago_id' => $pago->metodoPagoId,
                    'monto' => $monto,
                    'monto_recibido' => $montoRecibido,
                    'vuelto' => $vuelto,
                    'referencia' => $pago->referencia,
                ];
            }

            if (abs($sumaPagos - $total) > 0.01) {
                throw new PagoInconsistenteException(
                    sprintf('La suma de pagos (%.2f) no coincide con el total calculado en servidor (%.2f).', $sumaPagos, $total)
                );
            }

            foreach ($lineas as $linea) {
                $this->inventario->descontarStock($command->localId, $linea['variante_id'], $linea['cantidad']);
            }

            $venta = $this->ventas->crearVenta(
                $command->clientUuid,
                $command->localId,
                $command->usuarioId,
                $subtotal,
                $descuento,
                $total,
                $vueltoTotal,
                $lineas,
                $pagosPersistir
            );

            $this->auditoria->registrar(
                $command->usuarioId,
                'VENTA_REGISTRADA',
                'ventas',
                $venta->id,
                [
                    'numero_ticket' => $venta->numeroTicket,
                    'local_id' => $venta->localId,
                    'total' => $venta->total,
                ],
                $command->ipOrigen
            );

            return $venta;
        });
    }
}
