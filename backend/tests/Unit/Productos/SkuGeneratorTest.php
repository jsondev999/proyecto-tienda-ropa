<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Productos;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sysell\Domain\Productos\SkuGenerator;

final class SkuGeneratorTest extends TestCase
{
    public function testGeneraSkuNormalizadoConFormatoCatModColTal(): void
    {
        // Act
        $sku = SkuGenerator::generar('Pantalones', 'CHI-02', 'Azul Marino', '32');
        $skuAcentos = SkuGenerator::generar('Camisas', 'oxf04', 'Añil Oscuro', 'M');

        // Assert
        $this->assertSame('PAN-CHI02-AZU-32', $sku);
        $this->assertSame('CAM-OXF04-ANI-M', $skuAcentos);
    }

    public function testRechazaSegmentoSinCaracteresAlfanumericos(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SkuGenerator::generar('---', 'MOD01', 'Negro', 'M');
    }
}
