<?php

declare(strict_types=1);

namespace Sysell\Application\Productos;

use InvalidArgumentException;
use Sysell\Domain\Auditoria\AuditoriaRepositoryInterface;
use Sysell\Domain\Catalogos\CategoriaRepositoryInterface;
use Sysell\Domain\Catalogos\ColorRepositoryInterface;
use Sysell\Domain\Catalogos\MarcaRepositoryInterface;
use Sysell\Domain\Catalogos\TallaRepositoryInterface;
use Sysell\Domain\Productos\ProductoAdminRepositoryInterface;
use Sysell\Domain\Productos\SkuGenerator;
use Sysell\Domain\Productos\VarianteRegistroInput;

/**
 * Alta atómica de prenda base, galería HD, variantes SKU y stock inicial L1/L2 (TSK-04.2 / DS-02 / RF-15, RF-74).
 */
final class RegistrarProductoConVariantesHandler
{
    public function __construct(
        private readonly ProductoAdminRepositoryInterface $productos,
        private readonly CategoriaRepositoryInterface $categorias,
        private readonly MarcaRepositoryInterface $marcas,
        private readonly TallaRepositoryInterface $tallas,
        private readonly ColorRepositoryInterface $colores,
        private readonly AuditoriaRepositoryInterface $auditoria
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function handle(RegistrarProductoConVariantesCommand $cmd): array
    {
        $categoria = $this->categorias->buscarPorId($cmd->categoriaId);
        if ($categoria === null || !$categoria->estaActivo()) {
            throw new InvalidArgumentException('Categoría inválida o inactiva en catálogo cerrado (RF-74).');
        }

        $marca = $this->marcas->buscarPorId($cmd->marcaId);
        if ($marca === null || !$marca->estaActivo()) {
            throw new InvalidArgumentException('Marca inválida o inactiva en catálogo cerrado (RF-74).');
        }

        $codigoModelo = strtoupper(trim($cmd->codigoModelo));
        $nombre = trim($cmd->nombre);
        $descripcion = $cmd->descripcion !== null && trim($cmd->descripcion) !== '' ? trim($cmd->descripcion) : null;

        if ($codigoModelo === '' || mb_strlen($codigoModelo) > 50) {
            throw new InvalidArgumentException('El código de modelo es obligatorio (máx. 50 caracteres).');
        }
        if ($nombre === '' || mb_strlen($nombre) > 150) {
            throw new InvalidArgumentException('El nombre de la prenda es obligatorio (máx. 150 caracteres).');
        }
        if ($cmd->precioCompra <= 0.0) {
            throw new InvalidArgumentException('El precio de compra debe ser mayor a 0.');
        }
        if ($cmd->precioVenta <= $cmd->precioCompra) {
            throw new InvalidArgumentException('El precio de venta debe ser estrictamente mayor al precio de compra.');
        }
        if ($cmd->variantes === []) {
            throw new InvalidArgumentException('Debe registrar al menos una variante de talla y color.');
        }

        $imagenesLimpias = [];
        foreach ($cmd->imagenes as $rawUrl) {
            $url = trim((string) $rawUrl);
            if ($url === '' || mb_strlen($url) > 512 || filter_var($url, FILTER_VALIDATE_URL) === false) {
                throw new InvalidArgumentException('Cada URL de imagen HD debe ser una URL válida de hasta 512 caracteres.');
            }
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if (!in_array($scheme, ['http', 'https'], true)) {
                throw new InvalidArgumentException('Las imágenes de producto deben usar esquema http o https.');
            }
            $imagenesLimpias[] = $url;
        }

        $paresVistos = [];
        $skusVistos = [];
        $variantesPreparadas = [];

        foreach ($cmd->variantes as $variante) {
            if (!$variante instanceof VarianteRegistroInput) {
                throw new InvalidArgumentException('Formato inválido de variante.');
            }
            if ($variante->stockInicialL1 < 0 || $variante->stockInicialL2 < 0) {
                throw new InvalidArgumentException('El stock inicial no puede ser negativo.');
            }

            $talla = $this->tallas->buscarPorId($variante->tallaId);
            if ($talla === null || !$talla->estaActivo()) {
                throw new InvalidArgumentException(sprintf('Talla #%d inválida o inactiva (RF-74).', $variante->tallaId));
            }
            $color = $this->colores->buscarPorId($variante->colorId);
            if ($color === null || !$color->estaActivo()) {
                throw new InvalidArgumentException(sprintf('Color #%d inválido o inactivo (RF-74).', $variante->colorId));
            }

            $pairKey = $variante->tallaId . ':' . $variante->colorId;
            if (isset($paresVistos[$pairKey])) {
                throw new InvalidArgumentException('No puede repetir la misma combinación de talla y color en una prenda.');
            }
            $paresVistos[$pairKey] = true;

            $sku = $variante->sku !== null && trim($variante->sku) !== ''
                ? strtoupper(trim($variante->sku))
                : SkuGenerator::generar($categoria->nombre(), $codigoModelo, $color->nombre(), $talla->nombre());

            if (mb_strlen($sku) > 60) {
                throw new InvalidArgumentException('El SKU generado supera los 60 caracteres.');
            }
            if (isset($skusVistos[$sku])) {
                throw new InvalidArgumentException(sprintf('SKU duplicado en la solicitud: %s', $sku));
            }
            $skusVistos[$sku] = true;

            $codigoBarras = $variante->codigoBarras !== null && trim($variante->codigoBarras) !== ''
                ? trim($variante->codigoBarras)
                : null;
            if ($codigoBarras !== null && mb_strlen($codigoBarras) > 60) {
                throw new InvalidArgumentException('El código de barras supera los 60 caracteres.');
            }

            $variantesPreparadas[] = [
                'talla_id' => $variante->tallaId,
                'color_id' => $variante->colorId,
                'sku' => $sku,
                'codigo_barras' => $codigoBarras,
                'stock_inicial_l1' => $variante->stockInicialL1,
                'stock_inicial_l2' => $variante->stockInicialL2,
            ];
        }

        $creado = $this->productos->registrarAtomico(
            [
                'categoria_id' => $cmd->categoriaId,
                'marca_id' => $cmd->marcaId,
                'codigo_modelo' => $codigoModelo,
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'precio_compra' => round($cmd->precioCompra, 2),
                'precio_venta' => round($cmd->precioVenta, 2),
            ],
            $imagenesLimpias,
            $variantesPreparadas
        );

        $this->auditoria->registrar(
            $cmd->actorId,
            'PRODUCTO_REGISTRADO',
            'productos',
            (int) $creado['id'],
            [
                'codigo_modelo' => $codigoModelo,
                'variantes_count' => count($variantesPreparadas),
                'imagenes_count' => count($imagenesLimpias),
            ],
            $cmd->ipOrigen
        );

        return $creado;
    }
}
