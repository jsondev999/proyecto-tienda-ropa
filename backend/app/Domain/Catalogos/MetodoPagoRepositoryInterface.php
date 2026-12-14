<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogos;

interface MetodoPagoRepositoryInterface
{
    /** @return MetodoPago[] */
    public function listar(bool $soloActivos = false): array;

    public function buscarPorId(int $id): ?MetodoPago;

    public function buscarPorNombre(string $nombre): ?MetodoPago;

    public function crear(MetodoPago $metodoPago): MetodoPago;

    public function actualizar(MetodoPago $metodoPago): void;

    public function eliminar(int $id): void;
}
