<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogos;

interface ColorRepositoryInterface
{
    /** @return Color[] */
    public function listar(bool $soloActivos = false): array;

    public function buscarPorId(int $id): ?Color;

    public function buscarPorNombre(string $nombre): ?Color;

    public function crear(Color $color): Color;

    public function actualizar(Color $color): void;

    public function eliminar(int $id): void;
}
