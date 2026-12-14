<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Auth;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sysell\Domain\Auth\Local;
use Sysell\Domain\Auth\Usuario;

final class UsuarioEntityTest extends TestCase
{
    public function testUsuarioValidaInvariantesDeDominioYExponeProyeccionSinPassword(): void
    {
        // Arrange & Act
        $usuario = new Usuario(
            10,
            1,
            'Carlos Mendoza',
            '45678901',
            'cmendoza',
            '$2y$12$hash_secreto_no_exponer',
            Usuario::ROL_VENDEDOR,
            0,
            false,
            true
        );

        // Assert
        $pub = $usuario->toPublicArray();
        $this->assertSame(10, $pub['id']);
        $this->assertSame('VENDEDOR', $pub['rol']);
        $this->assertArrayNotHasKey('password_hash', $pub);
        $this->assertStringNotContainsString('hash_secreto', (string) json_encode($pub));
    }

    public function testUsuarioRechazaRolInvalidoYCamposVacios(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Usuario(1, 1, 'Nombre', '40112233', 'user', 'hash', 'SUPERADMIN', 0, false, true);
    }

    public function testUsuarioSoportaDesbloqueoDesactivacionResetPasswordYPerfil(): void
    {
        // Arrange
        $usuario = new Usuario(2, 1, 'Vendedor Uno', '41223344', 'vendedor1', 'hash_inicial', Usuario::ROL_VENDEDOR, 0, false, true);

        // Act: 3 fallos -> bloqueo RF-06 -> desbloqueo RF-14
        $this->assertFalse($usuario->registrarFalloAutenticacion());
        $this->assertFalse($usuario->registrarFalloAutenticacion());
        $this->assertTrue($usuario->registrarFalloAutenticacion());
        $this->assertTrue($usuario->estaBloqueado());

        $usuario->desbloquear();
        $usuario->desactivar();
        $this->assertFalse($usuario->estaActivo());
        $usuario->activar();
        $usuario->actualizarPasswordHash('hash_nuevo_bcrypt');
        $usuario->actualizarPerfil('Vendedor Actualizado', 2, Usuario::ROL_ADMINISTRADOR);

        // Assert
        $this->assertFalse($usuario->estaBloqueado());
        $this->assertSame(0, $usuario->intentosFallidos());
        $this->assertTrue($usuario->estaActivo());
        $this->assertSame('hash_nuevo_bcrypt', $usuario->passwordHash());
        $this->assertSame('Vendedor Actualizado', $usuario->nombreCompleto());
        $this->assertSame(2, $usuario->localId());
        $this->assertSame('ADMINISTRADOR', $usuario->rol());
    }

    public function testLocalValidaNombreYDireccionYSerializaCorrectamente(): void
    {
        // Arrange & Act
        $local = new Local(
            1,
            'Local Principal - Av. San Martín',
            'Av. San Martín N° 450, Tacna, Perú',
            '052-412345',
            -18.0146,
            -70.2536,
            true
        );

        // Assert
        $arr = $local->toArray();
        $this->assertSame(1, $local->id());
        $this->assertSame('Local Principal - Av. San Martín', $arr['nombre']);
        $this->assertTrue($local->estaActivo());
        $this->assertSame(-18.0146, $arr['latitud']);

        $this->expectException(InvalidArgumentException::class);
        new Local(2, '   ', 'Dirección válida');
    }
}
