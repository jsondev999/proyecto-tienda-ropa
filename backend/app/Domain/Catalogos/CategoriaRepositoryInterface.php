<?php

declare(strict_types=1);

namespace Sysell\Domain\Catalogos;

interface CategoriaRepositoryInterface
{
    /** @return Categoria[] */
    public function listar(bool $soloActivos = false): array;

    public function buscarPorId(int $id): ?Categoria;

    public function buscarPorNombre(string $nombre): ?Categoria;

    public function crear(Categoria $categoria): Categoria;

    public function actualizar(Categoria $categoria): void;

    public function eliminar(int $id): void;
}
