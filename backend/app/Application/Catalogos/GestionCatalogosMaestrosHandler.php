<?php

declare(strict_types=1);

namespace Sysell\Application\Catalogos;

use InvalidArgumentException;
use Sysell\Domain\Auditoria\AuditoriaRepositoryInterface;
use Sysell\Domain\Auth\Local;
use Sysell\Domain\Auth\LocalRepositoryInterface;
use Sysell\Domain\Catalogos\CatalogoNoEncontradoException;
use Sysell\Domain\Catalogos\Categoria;
use Sysell\Domain\Catalogos\CategoriaRepositoryInterface;
use Sysell\Domain\Catalogos\Color;
use Sysell\Domain\Catalogos\ColorRepositoryInterface;
use Sysell\Domain\Catalogos\Marca;
use Sysell\Domain\Catalogos\MarcaRepositoryInterface;
use Sysell\Domain\Catalogos\MetodoPago;
use Sysell\Domain\Catalogos\MetodoPagoRepositoryInterface;
use Sysell\Domain\Catalogos\Talla;
use Sysell\Domain\Catalogos\TallaRepositoryInterface;

/**
 * Casos de uso de catálogos maestros cerrados y locales (TSK-03.2 / HU-03 / RF-26..34, RF-28, RF-45, RF-74, RNF-12).
 */
final class GestionCatalogosMaestrosHandler
{
    public const TIPOS_VALIDOS = ['categorias', 'marcas', 'tallas', 'colores', 'metodos-pago'];

    public function __construct(
        private readonly CategoriaRepositoryInterface $categorias,
        private readonly MarcaRepositoryInterface $marcas,
        private readonly TallaRepositoryInterface $tallas,
        private readonly ColorRepositoryInterface $colores,
        private readonly MetodoPagoRepositoryInterface $metodosPago,
        private readonly LocalRepositoryInterface $locales,
        private readonly AuditoriaRepositoryInterface $auditoria
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarLocales(): array
    {
        return array_map(
            static fn (Local $local): array => $local->toArray(),
            $this->locales->listarActivos()
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listar(string $tipo, bool $soloActivos = false): array
    {
        $this->assertTipoValido($tipo);

        return match ($tipo) {
            'categorias' => array_map(static fn (Categoria $e): array => $e->toArray(), $this->categorias->listar($soloActivos)),
            'marcas' => array_map(static fn (Marca $e): array => $e->toArray(), $this->marcas->listar($soloActivos)),
            'tallas' => array_map(static fn (Talla $e): array => $e->toArray(), $this->tallas->listar($soloActivos)),
            'colores' => array_map(static fn (Color $e): array => $e->toArray(), $this->colores->listar($soloActivos)),
            'metodos-pago' => array_map(static fn (MetodoPago $e): array => $e->toArray(), $this->metodosPago->listar($soloActivos)),
        };
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function crear(string $tipo, array $payload, int $actorId, string $ipOrigen = '127.0.0.1'): array
    {
        $this->assertTipoValido($tipo);
        $nombre = (string) ($payload['nombre'] ?? '');
        $activo = array_key_exists('activo', $payload) ? (bool) $payload['activo'] : true;

        $creado = match ($tipo) {
            'categorias' => $this->categorias->crear(new Categoria(
                0,
                $nombre,
                isset($payload['descripcion']) && $payload['descripcion'] !== null ? (string) $payload['descripcion'] : null,
                $activo
            ))->toArray(),
            'marcas' => $this->marcas->crear(new Marca(0, $nombre, $activo))->toArray(),
            'tallas' => $this->tallas->crear(new Talla(0, $nombre, $activo))->toArray(),
            'colores' => $this->colores->crear(new Color(
                0,
                $nombre,
                isset($payload['codigo_hex']) && $payload['codigo_hex'] !== null ? (string) $payload['codigo_hex'] : null,
                $activo
            ))->toArray(),
            'metodos-pago' => $this->metodosPago->crear(new MetodoPago(0, $nombre, $activo))->toArray(),
        };

        $this->auditoria->registrar(
            $actorId,
            'CATALOGO_ITEM_CREADO',
            $tipo,
            (int) $creado['id'],
            ['nombre' => $creado['nombre']],
            $ipOrigen
        );

        return $creado;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function actualizar(string $tipo, int $id, array $payload, int $actorId, string $ipOrigen = '127.0.0.1'): array
    {
        $this->assertTipoValido($tipo);
        $nombre = (string) ($payload['nombre'] ?? '');
        $activo = array_key_exists('activo', $payload) ? (bool) $payload['activo'] : true;

        switch ($tipo) {
            case 'categorias':
                $entidad = $this->categorias->buscarPorId($id);
                if ($entidad === null) {
                    throw new CatalogoNoEncontradoException(sprintf('Categoría #%d no encontrada.', $id));
                }
                $desc = array_key_exists('descripcion', $payload)
                    ? ($payload['descripcion'] !== null ? (string) $payload['descripcion'] : null)
                    : $entidad->descripcion();
                $entidad->actualizar($nombre, $desc, $activo);
                $this->categorias->actualizar($entidad);
                $data = $entidad->toArray();
                break;
            case 'marcas':
                $entidad = $this->marcas->buscarPorId($id);
                if ($entidad === null) {
                    throw new CatalogoNoEncontradoException(sprintf('Marca #%d no encontrada.', $id));
                }
                $entidad->actualizar($nombre, $activo);
                $this->marcas->actualizar($entidad);
                $data = $entidad->toArray();
                break;
            case 'tallas':
                $entidad = $this->tallas->buscarPorId($id);
                if ($entidad === null) {
                    throw new CatalogoNoEncontradoException(sprintf('Talla #%d no encontrada.', $id));
                }
                $entidad->actualizar($nombre, $activo);
                $this->tallas->actualizar($entidad);
                $data = $entidad->toArray();
                break;
            case 'colores':
                $entidad = $this->colores->buscarPorId($id);
                if ($entidad === null) {
                    throw new CatalogoNoEncontradoException(sprintf('Color #%d no encontrado.', $id));
                }
                $hex = array_key_exists('codigo_hex', $payload)
                    ? ($payload['codigo_hex'] !== null ? (string) $payload['codigo_hex'] : null)
                    : $entidad->codigoHex();
                $entidad->actualizar($nombre, $hex, $activo);
                $this->colores->actualizar($entidad);
                $data = $entidad->toArray();
                break;
            default:
                $entidad = $this->metodosPago->buscarPorId($id);
                if ($entidad === null) {
                    throw new CatalogoNoEncontradoException(sprintf('Método de pago #%d no encontrado.', $id));
                }
                $entidad->actualizar($nombre, $activo);
                $this->metodosPago->actualizar($entidad);
                $data = $entidad->toArray();
                break;
        }

        $this->auditoria->registrar(
            $actorId,
            'CATALOGO_ITEM_ACTUALIZADO',
            $tipo,
            $id,
            ['nombre' => $data['nombre']],
            $ipOrigen
        );

        return $data;
    }

    public function eliminar(string $tipo, int $id, int $actorId, string $ipOrigen = '127.0.0.1'): void
    {
        $this->assertTipoValido($tipo);
        $repo = match ($tipo) {
            'categorias' => $this->categorias,
            'marcas' => $this->marcas,
            'tallas' => $this->tallas,
            'colores' => $this->colores,
            'metodos-pago' => $this->metodosPago,
        };

        if ($repo->buscarPorId($id) === null) {
            throw new CatalogoNoEncontradoException(sprintf('Registro #%d no encontrado en %s.', $id, $tipo));
        }

        $repo->eliminar($id);

        $this->auditoria->registrar(
            $actorId,
            'CATALOGO_ITEM_ELIMINADO',
            $tipo,
            $id,
            null,
            $ipOrigen
        );
    }

    private function assertTipoValido(string $tipo): void
    {
        if (!in_array($tipo, self::TIPOS_VALIDOS, true)) {
            throw new InvalidArgumentException(sprintf('Tipo de catálogo no soportado: %s', $tipo));
        }
    }
}
