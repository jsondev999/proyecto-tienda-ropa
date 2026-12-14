<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Auth;

use PHPUnit\Framework\TestCase;
use Sysell\Application\Auth\LoginCommand;
use Sysell\Application\Auth\LoginCommandHandler;
use Sysell\Application\Auth\LogoutCommand;
use Sysell\Application\Auth\LogoutCommandHandler;
use Sysell\Domain\Auth\CredencialesInvalidasException;
use Sysell\Domain\Auth\CuentaBloqueadaException;
use Sysell\Domain\Auth\Usuario;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryAuditoriaRepository;
use Sysell\Infrastructure\Persistence\InMemory\InMemoryUsuarioRepository;
use Sysell\Infrastructure\Security\BcryptPasswordHasher;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;

final class LoginCommandHandlerTest extends TestCase
{
    private InMemoryUsuarioRepository $usuarios;
    private BcryptPasswordHasher $hasher;
    private SanctumStyleTokenIssuer $tokens;
    private InMemoryAuditoriaRepository $auditoria;
    private LoginCommandHandler $handler;

    protected function setUp(): void
    {
        $this->usuarios = new InMemoryUsuarioRepository();
        $this->hasher = new BcryptPasswordHasher();
        $this->tokens = new SanctumStyleTokenIssuer('test_secret_sysell_unidad2_32_chars');
        $this->auditoria = new InMemoryAuditoriaRepository();
        $this->handler = new LoginCommandHandler(
            $this->usuarios,
            $this->hasher,
            $this->tokens,
            $this->auditoria
        );
    }

    public function testLoginExitosoModoPosTokenYModoSpaCookie(): void
    {
        // Arrange
        $cmdPos = new LoginCommand('vendedor1', 'Vendedor1234!', 'pos_token', '10.0.0.5');
        $cmdSpa = new LoginCommand('admin', 'Admin1234!', 'spa_cookie', '10.0.0.6');

        // Act
        $resPos = $this->handler->handle($cmdPos);
        $resSpa = $this->handler->handle($cmdSpa);

        // Assert
        $this->assertNotNull($resPos['token']);
        $this->assertNull($resPos['cookie_token']);
        $this->assertSame('VENDEDOR', $resPos['usuario']['rol']);
        $this->assertArrayNotHasKey('password_hash', $resPos['usuario']);

        $this->assertNull($resSpa['token']);
        $this->assertNotNull($resSpa['cookie_token']);
        $this->assertSame('ADMINISTRADOR', $resSpa['usuario']['rol']);
        $this->assertCount(2, $this->auditoria->eventos);
    }

    public function testBloqueoExactoAlTercerIntentoFallidoConsecutivo(): void
    {
        // Arrange
        $cmdFail = new LoginCommand('vendedor1', 'ClaveErronea', 'pos_token', '10.0.0.10');

        // Act & Assert: Fallo 1 -> 401 genérico
        try {
            $this->handler->handle($cmdFail);
            $this->fail('Debió lanzar CredencialesInvalidasException en el intento 1');
        } catch (CredencialesInvalidasException $e) {
            $this->assertSame(401, $e->getCode());
        }

        // Act & Assert: Fallo 2 -> 401 genérico
        try {
            $this->handler->handle($cmdFail);
            $this->fail('Debió lanzar CredencialesInvalidasException en el intento 2');
        } catch (CredencialesInvalidasException $e) {
            $this->assertSame(401, $e->getCode());
        }

        // Act & Assert: Fallo 3 -> 403 cuenta bloqueada (RF-06)
        try {
            $this->handler->handle($cmdFail);
            $this->fail('Debió lanzar CuentaBloqueadaException en el intento 3');
        } catch (CuentaBloqueadaException $e) {
            $this->assertSame(403, $e->getCode());
        }

        $actualizado = $this->usuarios->buscarPorUsername('vendedor1');
        $this->assertNotNull($actualizado);
        $this->assertTrue($actualizado->estaBloqueado());
        $this->assertSame(3, $actualizado->intentosFallidos());

        // Intento 4 incluso con clave correcta sigue bloqueado (403)
        $this->expectException(CuentaBloqueadaException::class);
        $this->handler->handle(new LoginCommand('vendedor1', 'Vendedor1234!', 'pos_token'));
    }

    public function testUsuarioInexistenteOInactivoUsaMensajesSeguros(): void
    {
        // Arrange
        $inactivo = new Usuario(
            99,
            1,
            'Usuario Inactivo',
            '99887766',
            'inactivo1',
            $this->hasher->hash('Clave1234!'),
            'VENDEDOR',
            0,
            false,
            false
        );
        $repo = new InMemoryUsuarioRepository(['inactivo1' => $inactivo]);
        $handler = new LoginCommandHandler($repo, $this->hasher, $this->tokens, $this->auditoria);

        // Act & Assert: Inexistente -> 401 genérico
        try {
            $handler->handle(new LoginCommand('no_existe', 'x', 'pos_token'));
            $this->fail('Debió fallar usuario inexistente');
        } catch (CredencialesInvalidasException $e) {
            $this->assertSame('Credenciales inválidas.', $e->getMessage());
        }

        // Act & Assert: Inactivo -> 403
        $this->expectException(CuentaBloqueadaException::class);
        $handler->handle(new LoginCommand('inactivo1', 'Clave1234!', 'pos_token'));
    }

    public function testLogoutRevocaElTokenEmitido(): void
    {
        // Arrange
        $login = $this->handler->handle(new LoginCommand('admin', 'Admin1234!', 'pos_token'));
        $token = (string) $login['token'];
        $logoutHandler = new LogoutCommandHandler($this->tokens, $this->auditoria);

        // Act
        $this->assertNotNull($this->tokens->verificar($token));
        $logoutHandler->handle(new LogoutCommand($token, 1, '127.0.0.1'));

        // Assert
        $this->assertNull($this->tokens->verificar($token));
    }

    public function testBcryptHasherUsaCosto12YDetectaNecesidadDeRehash(): void
    {
        // Arrange
        $hashCost12 = $this->hasher->hash('ClaveSegura123!');
        $hashCost10 = password_hash('ClaveSegura123!', PASSWORD_BCRYPT, ['cost' => 10]);

        // Act
        $info = password_get_info($hashCost12);

        // Assert
        $this->assertSame(12, $info['options']['cost'] ?? null);
        $this->assertFalse($this->hasher->needsRehash($hashCost12));
        $this->assertTrue($this->hasher->needsRehash($hashCost10));
    }

    public function testLoginExitosoAntesDelTercerFalloReiniciaContadorDeIntentos(): void
    {
        // Arrange
        $cmdFail = new LoginCommand('vendedor1', 'ClaveIncorrecta', 'pos_token', '10.0.0.15');
        $cmdOk = new LoginCommand('vendedor1', 'Vendedor1234!', 'pos_token', '10.0.0.15');

        // Act: 2 fallos seguidos de 1 acceso exitoso
        try {
            $this->handler->handle($cmdFail);
        } catch (CredencialesInvalidasException) {
        }
        try {
            $this->handler->handle($cmdFail);
        } catch (CredencialesInvalidasException) {
        }
        $loginOk = $this->handler->handle($cmdOk);
        $despuesExito = $this->usuarios->buscarPorUsername('vendedor1');

        // Assert tras login exitoso antes del siguiente fallo
        $this->assertNotNull($loginOk['token']);
        $this->assertNotNull($despuesExito);
        $this->assertSame(0, $despuesExito->intentosFallidos());
        $this->assertFalse($despuesExito->estaBloqueado());

        // Nuevo fallo posterior debe contar como intento 1 (no bloquear)
        try {
            $this->handler->handle($cmdFail);
        } catch (CredencialesInvalidasException) {
        }
        $trasNuevoFallo = $this->usuarios->buscarPorUsername('vendedor1');

        // Assert
        $this->assertNotNull($trasNuevoFallo);
        $this->assertSame(1, $trasNuevoFallo->intentosFallidos());
        $this->assertFalse($trasNuevoFallo->estaBloqueado());
    }

    public function testLoginCommandValidaClientModeYNormalizaUsername(): void
    {
        // Arrange & Act
        $cmd = new LoginCommand('  admin  ', 'Admin1234!', 'spa_cookie');

        // Assert
        $this->assertSame('admin', $cmd->username);
        $this->assertSame('spa_cookie', $cmd->clientMode);

        $this->expectException(\InvalidArgumentException::class);
        new LoginCommand('admin', 'Admin1234!', 'invalid_mode');
    }

    public function testSanctumIssuerEmiteTokensDistintosConJtiYRechazaManipulados(): void
    {
        // Arrange
        $usuario = $this->usuarios->buscarPorUsername('admin');
        $this->assertNotNull($usuario);

        // Act
        $tokenA = $this->tokens->emitir($usuario, 'pos_token');
        $tokenB = $this->tokens->emitir($usuario, 'pos_token');
        $claimsA = $this->tokens->verificar($tokenA);
        $this->tokens->revocar($tokenA);

        // Assert
        $this->assertNotSame($tokenA, $tokenB);
        $this->assertNotNull($claimsA);
        $this->assertNotEmpty($claimsA['jti'] ?? null);
        $this->assertNull($this->tokens->verificar($tokenA));
        $this->assertNotNull($this->tokens->verificar($tokenB));
        $this->assertNull($this->tokens->verificar('token_malformado'));
        $this->assertNull($this->tokens->verificar($tokenB . 'x'));
    }
}
