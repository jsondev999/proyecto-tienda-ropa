<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDOException;
use Sysell\Domain\Catalogos\CatalogoDuplicadoException;
use Sysell\Domain\Catalogos\CatalogoEnUsoException;

/**
 * Mapea violaciones de integridad SQL (MySQL 8 y SQLite) a excepciones de dominio 409.
 */
final class PdoCatalogoConstraintMapper
{
    public static function mapWriteException(PDOException $e, string $entidad, string $nombre): never
    {
        $code = (int) ($e->errorInfo[1] ?? 0);
        $msg = $e->getMessage();

        if ($code === 1062 || stripos($msg, 'UNIQUE') !== false || stripos($msg, 'Duplicate') !== false) {
            throw new CatalogoDuplicadoException(sprintf('Ya existe %s con el nombre "%s".', $entidad, $nombre));
        }

        throw $e;
    }

    public static function mapDeleteException(PDOException $e, string $entidad, int $id): never
    {
        $code = (int) ($e->errorInfo[1] ?? 0);
        $msg = $e->getMessage();

        if ($code === 1451 || stripos($msg, 'FOREIGN KEY') !== false || stripos($msg, 'constraint fails') !== false) {
            throw new CatalogoEnUsoException(
                sprintf('No se puede eliminar %s #%d porque está referenciado por otros registros.', $entidad, $id)
            );
        }

        throw $e;
    }
}
