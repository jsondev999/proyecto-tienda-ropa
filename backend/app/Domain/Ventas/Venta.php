<?php

declare(strict_types=1);

namespace Sysell\Domain\Ventas;

final class Venta
{
    public const LEYENDA_TICKET_INTERNO = 'Comprobante de Control Interno — Sin Valor Tributario';

    public function __construct(
        public readonly int $id,
        public readonly string $numeroTicket,
        public readonly ?string $clientUuid,
        public readonly int $localId,
        public readonly int $usuarioId,
        public readonly float $subtotal,
        public readonly float $descuento,
        public readonly float $total,
        public readonly float $vueltoTotal,
        public readonly string $estado,
        public readonly string $fechaVenta
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'numero_ticket' => $this->numeroTicket,
            'client_uuid' => $this->clientUuid,
            'local_id' => $this->localId,
            'usuario_id' => $this->usuarioId,
            'subtotal' => round($this->subtotal, 2),
            'descuento' => round($this->descuento, 2),
            'total' => round($this->total, 2),
            'vuelto_total' => round($this->vueltoTotal, 2),
            'estado' => $this->estado,
            'leyenda_ticket' => self::LEYENDA_TICKET_INTERNO,
            'fecha_venta' => $this->fechaVenta,
        ];
    }
}
