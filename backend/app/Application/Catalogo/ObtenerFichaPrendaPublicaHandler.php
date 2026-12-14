<?php

declare(strict_types=1);

namespace Sysell\Application\Catalogo;

use Sysell\Domain\Catalogo\CatalogoPublicoRepositoryInterface;

final class ObtenerFichaPrendaPublicaHandler
{
    public function __construct(
        private readonly CatalogoPublicoRepositoryInterface $catalogo
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function handle(ObtenerFichaPrendaPublicaQuery $query): ?array
    {
        $prenda = $this->catalogo->obtenerPorId($query->productoId);
        return $prenda?->toArray();
    }
}
