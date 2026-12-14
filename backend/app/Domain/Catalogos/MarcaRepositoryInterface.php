<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogos;

interface MarcaRepositoryInterface
{
    /** @return Marca[] */
    public function listar(bool $soloActivos = false): array;

    public function buscarPorId(int $id): ?Marca;

    public function buscarPorNombre(string $nombre): ?Marca;

    public function crear(Marca $marca): Marca;

    public function actualizar(Marca $marca): void;

    public function eliminar(int $id): void;
}
