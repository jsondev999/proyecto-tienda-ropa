<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Persistence\InMemory;

use Sysell\Domain\Auth\Usuario;
use Sysell\Domain\Catalogo\PrendaPublica;
use Sysell\Domain\Catalogo\VariantePublica;

final class InMemorySeedData
{
    /** @return array<string, Usuario> */
    public static function usuarios(): array
    {
        return [
            'admin' => new Usuario(
                1,
                1,
                'Administrador General',
                '40112233',
                'admin',
                '$2y$12$G7vIRuMcWCTg9YTF89eFReUFqCRdjIPrIHZh3D0p0ZANn8fXy5yny',
                'ADMINISTRADOR',
                0,
                false,
                true
            ),
            'vendedor1' => new Usuario(
                2,
                1,
                'Vendedor Tienda Principal',
                '41223344',
                'vendedor1',
                '$2y$12$59NkaP1UTbchiH0EtuL.5OEekZR5KvjJJE65lJVKplZHPqBu06tN2',
                'VENDEDOR',
                0,
                false,
                true
            ),
            'vendedor2' => new Usuario(
                3,
                2,
                'Vendedor Sucursal Mall',
                '42334455',
                'vendedor2',
                '$2y$12$yUg7yTbMh08FHGlxMbDnFO.Af.g5WLV1g.L78RfhDE2Vq02xPhpRC',
                'VENDEDOR',
                0,
                false,
                true
            ),
        ];
    }

    /** @return PrendaPublica[] */
    public static function prendasPublicas(): array
    {
        return [
            new PrendaPublica(
                1,
                'CAM-OXF-01',
                'Camisa Oxford Slim Fit',
                'Camisa formal de algodón peinado manga larga',
                'Camisas',
                "Machi's Collection",
                129.90,
                ['https://cdn.machis.pe/camisa-oxford-azul.jpg'],
                [
                    new VariantePublica(1, 'CAM-OXF-AZM-M', 'M', 'Azul Marino', '#000080', 12, 8),
                    new VariantePublica(2, 'CAM-OXF-BLA-L', 'L', 'Blanco', '#FFFFFF', 4, 3),
                ]
            ),
            new PrendaPublica(
                2,
                'PAN-CHI-02',
                'Pantalón Chino Gabardina',
                'Pantalón casual corte recto para oficina y mostrador',
                'Pantalones',
                'Dockers',
                159.00,
                ['https://cdn.machis.pe/pantalon-chino-beige.jpg'],
                [
                    new VariantePublica(3, 'PAN-CHI-BEI-32', '32', 'Beige', '#F5F5DC', 6, 5),
                ]
            ),
        ];
    }

    /**
     * @return array<string, array{stock_actual: int, precio_venta: float, precio_compra: float, sku: string}>
     */
    public static function inventarioPorLocalVariante(): array
    {
        return [
            '1:1' => ['stock_actual' => 12, 'precio_venta' => 129.90, 'precio_compra' => 68.00, 'sku' => 'CAM-OXF-AZM-M'],
            '2:1' => ['stock_actual' => 8, 'precio_venta' => 129.90, 'precio_compra' => 68.00, 'sku' => 'CAM-OXF-AZM-M'],
            '1:2' => ['stock_actual' => 4, 'precio_venta' => 129.90, 'precio_compra' => 68.00, 'sku' => 'CAM-OXF-BLA-L'],
            '2:2' => ['stock_actual' => 3, 'precio_venta' => 129.90, 'precio_compra' => 68.00, 'sku' => 'CAM-OXF-BLA-L'],
            '1:3' => ['stock_actual' => 6, 'precio_venta' => 159.00, 'precio_compra' => 85.00, 'sku' => 'PAN-CHI-BEI-32'],
            '2:3' => ['stock_actual' => 5, 'precio_venta' => 159.00, 'precio_compra' => 85.00, 'sku' => 'PAN-CHI-BEI-32'],
        ];
    }
}
