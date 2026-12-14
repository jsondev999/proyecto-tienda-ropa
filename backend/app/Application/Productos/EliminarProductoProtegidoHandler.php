<?php

declare(strict_types=1);

namespace Sysell\Application\Productos;

use Sysell\Domain\Auditoria\AuditoriaRepositoryInterface;
use Sysell\Domain\Productos\ProductoAdminRepositoryInterface;
use Sysell\Domain\Productos\ProductoConVentasHistoricasException;
use Sysell\Domain\Productos\ProductoNoEncontradoException;

/**
 * Baja protegida de prenda (TSK-04.2 / RF-17):
 * - Si tiene ventas históricas, desactiva lógicamente (o rechaza con 409 si se solicita borrado físico).
 * - Si nunca se vendió, permite eliminación física segura.
 */
final class EliminarProductoProtegidoHandler
{
    public function __construct(
        private readonly ProductoAdminRepositoryInterface $productos,
        private readonly AuditoriaRepositoryInterface $auditoria
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function handle(
        int $productoId,
        bool $forzarFisico,
        int $actorId,
        string $ipOrigen = '127.0.0.1'
    ): array {
        $existente = $this->productos->buscarPorId($productoId);
        if ($existente === null) {
            throw new ProductoNoEncontradoException(sprintf('Prenda #%d no encontrada.', $productoId));
        }

        if ($this->productos->tieneVentasHistoricas($productoId)) {
            if ($forzarFisico) {
                throw new ProductoConVentasHistoricasException();
            }

            $this->productos->desactivarLogicamente($productoId);
            $this->auditoria->registrar(
                $actorId,
                'PRODUCTO_DESACTIVADO_LOGICO',
                'productos',
                $productoId,
                ['motivo' => 'ventas_historicas_rf17'],
                $ipOrigen
            );

            return [
                'modo' => 'DESACTIVACION_LOGICA',
                'producto_id' => $productoId,
                'activo' => false,
            ];
        }

        $this->productos->eliminarFisicamente($productoId);
        $this->auditoria->registrar(
            $actorId,
            'PRODUCTO_ELIMINADO_FISICO',
            'productos',
            $productoId,
            ['codigo_modelo' => $existente['codigo_modelo']],
            $ipOrigen
        );

        return [
            'modo' => 'ELIMINACION_FISICA',
            'producto_id' => $productoId,
            'activo' => false,
        ];
    }
}
