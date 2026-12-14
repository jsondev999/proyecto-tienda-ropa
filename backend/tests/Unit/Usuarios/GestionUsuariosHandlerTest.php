<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Usuarios;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sysell\Application\Usuarios\GestionUsuariosHandler;
use Sysell\Domain\Auth\Usuario;
use Sysell\Domain\Auth\UsuarioDuplicadoException;
use Sysell\Domain\Auth\UsuarioNoEncontradoException;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryAuditoriaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryUsuarioRepository;
use Sysell\Infrastructure\Security\BcryptPasswordHasher;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;

final class GestionUsuariosHandlerTest extends TestCase
{
    private InMemoryUsuarioRepository $usuarios;
    private BcryptPasswordHasher $hasher;
    private SanctumStyleTokenIssuer $tokens;
    private InMemoryAuditoriaRepository $auditoria;
    private GestionUsuariosHandler $handler;

    protected function setUp(): void
    {
        $this->usuarios = new InMemoryUsuarioRepository();
        $this->hasher = new BcryptPasswordHasher();
        $this->tokens = new SanctumStyleTokenIssuer('usuarios_unit_secret_32_characters');
        $this->auditoria = new InMemoryAuditoriaRepository();
        $this->handler = new GestionUsuariosHandler(
            $this->usuarios,
            $this->hasher,
            $this->tokens,
            $this->auditoria
        );
    }

    public function testListaPaginadaSinExponerPasswordHash(): void
    {
        // Act
        $res = $this->handler->listar(1, 2, Usuario::ROL_VENDEDOR, true, null);

        // Assert
        $this->assertCount(2, $res['items']);
        $this->assertSame(1, $res['meta']['page']);
        $this->assertSame(2, $res['meta']['total']);
        foreach ($res['items'] as $u) {
            $this->assertSame('VENDEDOR', $u['rol']);
            $this->assertArrayNotHasKey('password_hash', $u);
        }
    }

    public function testCreaUsuarioConHashBcryptCost12YValidaUnicidad(): void
    {
        // Act
        $creado = $this->handler->crear(
            'Carlos Mendoza',
            '77889900',
            'cmendoza',
            'ClaveSegura123!',
            Usuario::ROL_VENDEDOR,
            2,
            1,
            '10.0.0.1'
        );
        $entidad = $this->usuarios->buscarPorUsername('cmendoza');

        // Assert
        $this->assertSame('cmendoza', $creado['username']);
        $this->assertSame(2, $creado['local_id']);
        $this->assertArrayNotHasKey('password_hash', $creado);
        $this->assertNotNull($entidad);
        $this->assertTrue($this->hasher->verify('ClaveSegura123!', $entidad->passwordHash()));
        $this->assertSame(12, password_get_info($entidad->passwordHash())['options']['cost'] ?? null);

        // Assert duplicado username -> 422
        try {
            $this->handler->crear('Otro', '77889901', 'cmendoza', 'ClaveSegura123!', Usuario::ROL_VENDEDOR, 1, 1);
            $this->fail('Debió rechazar username duplicado');
        } catch (UsuarioDuplicadoException $e) {
            $this->assertSame(422, $e->getCode());
        }

        // Assert duplicado documento_identidad -> 422
        try {
            $this->handler->crear('Otro', '77889900', 'otro_user', 'ClaveSegura123!', Usuario::ROL_VENDEDOR, 1, 1);
            $this->fail('Debió rechazar documento_identidad duplicado');
        } catch (UsuarioDuplicadoException $e) {
            $this->assertSame(422, $e->getCode());
        }
    }

    public function testRechazaPasswordMenorA8Caracteres(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->handler->crear('Test', '70001111', 'tuser', '1234567', Usuario::ROL_VENDEDOR, 1, 1);
    }

    public function testActualizaDesactivaDesbloqueaYReseteaClaveRevocandoTokens(): void
    {
        // Arrange: emitir tokens activos para vendedor1 (id = 2)
        $vendedor = $this->usuarios->buscarPorId(2);
        $this->assertNotNull($vendedor);
        $token1 = $this->tokens->emitir($vendedor, 'pos_token');
        $this->assertNotNull($this->tokens->verificar($token1));

        // Act: actualizar perfil, desactivar -> revoca token1
        $actualizado = $this->handler->actualizar(2, 'Vendedor Actualizado', 2, Usuario::ROL_ADMINISTRADOR, 1);
        $desactivado = $this->handler->desactivar(2, 'Renuncia temporal', 1);

        // Assert
        $this->assertSame('Vendedor Actualizado', $actualizado['nombre_completo']);
        $this->assertSame(2, $actualizado['local_id']);
        $this->assertSame('ADMINISTRADOR', $actualizado['rol']);
        $this->assertFalse($desactivado['activo']);
        $this->assertNull($this->tokens->verificar($token1));

        // Arrange: bloquear y desbloquear
        $vendedor->registrarFalloAutenticacion();
        $vendedor->registrarFalloAutenticacion();
        $vendedor->registrarFalloAutenticacion();
        $this->assertTrue($vendedor->estaBloqueado());

        $desbloqueado = $this->handler->desbloquear(2, 'Verificado por admin', 1);
        $this->assertFalse($desbloqueado['bloqueado']);

        // Act: emitir nuevo token2 y resetear clave -> revoca token2
        $token2 = $this->tokens->emitir($vendedor, 'spa_cookie');
        $this->assertNotNull($this->tokens->verificar($token2));
        $this->handler->resetearPassword(2, 'NuevaClave2026!', 1);

        // Assert
        $this->assertNull($this->tokens->verificar($token2));
        $this->assertTrue($this->hasher->verify('NuevaClave2026!', $vendedor->passwordHash()));
    }

    public function testLanza404SiUsuarioNoExiste(): void
    {
        $this->expectException(UsuarioNoEncontradoException::class);
        $this->handler->desbloquear(999, null, 1);
    }
}
