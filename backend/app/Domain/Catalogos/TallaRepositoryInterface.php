<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogos;

interface TallaRepositoryInterface
{
    /** @return Talla[] */
    public function listar(bool $soloActivos = false): array;

    public function buscarPorId(int $id): ?Talla;

    public function buscarPorNombre(string $nombre): ?Talla;

    public function crear(Talla $talla): Talla;

    public function actualizar(Talla $talla): void;

    public function eliminar(int $id): void;
}
