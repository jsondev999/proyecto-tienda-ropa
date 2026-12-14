<?php

declare(strict_types=1);

namespace Sysell\Domain\Auth;

interface LocalRepositoryInterface
{
    public function buscarPorId(int $id): ?Local;

    /**
     * @return Local[]
     */
    public function listarActivos(): array;
}
