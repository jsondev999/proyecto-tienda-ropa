<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence;

use PDO;
use Sysell\Domain\Catalogo\CatalogoPublicoRepositoryInterface;
use Sysell\Domain\Catalogo\PrendaPublica;
use Sysell\Domain\Catalogo\VariantePublica;

/**
 * Consulta estrictamente columnas públicas (nunca selecciona precio_compra).
 */
final class PdoCatalogoPublicoRepository implements CatalogoPublicoRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function listarPaginado(
        int $page,
        int $pageSize,
        ?string $categoria = null,
        ?string $talla = null,
        ?string $color = null,
        ?float $precioMin = null,
        ?float $precioMax = null
    ): array {
        $productos = $this->cargarProductosActivos($precioMin, $precioMax);
        $filtrados = array_values(array_filter(
            $productos,
            static function (PrendaPublica $p) use ($categoria, $talla, $color): bool {
                if ($categoria !== null && $categoria !== '' && strcasecmp($p->categoria, $categoria) !== 0) {
                    return false;
                }
                if ($talla !== null && $talla !== '') {
                    $tieneTalla = false;
                    foreach ($p->variantes as $v) {
                        if (strcasecmp($v->talla, $talla) === 0) {
                            $tieneTalla = true;
                            break;
                        }
                    }
                    if (!$tieneTalla) {
                        return false;
                    }
                }
                if ($color !== null && $color !== '') {
                    $tieneColor = false;
                    foreach ($p->variantes as $v) {
                        if (strcasecmp($v->color, $color) === 0) {
                            $tieneColor = true;
                            break;
                        }
                    }
                    if (!$tieneColor) {
                        return false;
                    }
                }
                return true;
            }
        ));

        $total = count($filtrados);
        $offset = ($page - 1) * $pageSize;
        return [
            'items' => array_slice($filtrados, $offset, $pageSize),
            'total' => $total,
        ];
    }

    public function buscarPredictivo(string $termino): array
    {
        $needle = mb_strtolower($termino);
        if ($needle === '') {
            return [];
        }
        return array_values(array_filter(
            $this->cargarProductosActivos(),
            static fn (PrendaPublica $p): bool => str_contains(mb_strtolower($p->nombre), $needle)
                || str_contains(mb_strtolower((string) $p->descripcion), $needle)
                || str_contains(mb_strtolower($p->codigoModelo), $needle)
        ));
    }

    public function obtenerPorId(int $productoId): ?PrendaPublica
    {
        foreach ($this->cargarProductosActivos() as $p) {
            if ($p->id === $productoId) {
                return $p;
            }
        }
        return null;
    }

    /**
     * @return PrendaPublica[]
     */
    private function cargarProductosActivos(?float $precioMin = null, ?float $precioMax = null): array
    {
        $clauses = ['p.activo = 1'];
        $params = [];
        if ($precioMin !== null) {
            $clauses[] = 'p.precio_venta >= :precio_min';
            $params['precio_min'] = $precioMin;
        }
        if ($precioMax !== null) {
            $clauses[] = 'p.precio_venta <= :precio_max';
            $params['precio_max'] = $precioMax;
        }

        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.codigo_modelo, p.nombre, p.descripcion,
                    c.nombre AS categoria, m.nombre AS marca, p.precio_venta
             FROM productos p
             INNER JOIN categorias c ON c.id = p.categoria_id
             INNER JOIN marcas m ON m.id = p.marca_id
             WHERE ' . implode(' AND ', $clauses) . '
             ORDER BY p.id ASC'
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $imgStmt = $this->pdo->prepare(
                'SELECT url FROM imagenes_producto WHERE producto_id = :id AND activo = 1 ORDER BY orden ASC'
            );
            $imgStmt->execute(['id' => $id]);
            $imagenes = array_map(
                static fn (array $r): string => (string) $r['url'],
                $imgStmt->fetchAll(PDO::FETCH_ASSOC)
            );

            $varStmt = $this->pdo->prepare(
                'SELECT vp.id AS variante_id, vp.sku, t.nombre AS talla, cl.nombre AS color, cl.codigo_hex,
                        COALESCE(SUM(CASE WHEN inv.local_id = 1 THEN inv.stock_actual ELSE 0 END), 0) AS stock_l1,
                        COALESCE(SUM(CASE WHEN inv.local_id = 2 THEN inv.stock_actual ELSE 0 END), 0) AS stock_l2
                 FROM variantes_producto vp
                 INNER JOIN tallas t ON t.id = vp.talla_id
                 INNER JOIN colores cl ON cl.id = vp.color_id
                 LEFT JOIN inventario inv ON inv.variante_id = vp.id
                 WHERE vp.producto_id = :id AND vp.activo = 1
                 GROUP BY vp.id, vp.sku, t.nombre, cl.nombre, cl.codigo_hex
                 ORDER BY vp.id ASC'
            );
            $varStmt->execute(['id' => $id]);
            $variantes = array_map(
                static fn (array $v): VariantePublica => new VariantePublica(
                    (int) $v['variante_id'],
                    (string) $v['sku'],
                    (string) $v['talla'],
                    (string) $v['color'],
                    $v['codigo_hex'] !== null ? (string) $v['codigo_hex'] : null,
                    (int) $v['stock_l1'],
                    (int) $v['stock_l2']
                ),
                $varStmt->fetchAll(PDO::FETCH_ASSOC)
            );

            $result[] = new PrendaPublica(
                $id,
                (string) $row['codigo_modelo'],
                (string) $row['nombre'],
                $row['descripcion'] !== null ? (string) $row['descripcion'] : null,
                (string) $row['categoria'],
                (string) $row['marca'],
                (float) $row['precio_venta'],
                $imagenes,
                $variantes
            );
        }

        return $result;
    }
}
