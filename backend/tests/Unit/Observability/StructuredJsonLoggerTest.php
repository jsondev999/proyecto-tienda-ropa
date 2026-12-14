<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Observability;

use PHPUnit\Framework\TestCase;
use Sysell\Domain\Auth\Usuario;
use Sysell\Infrastructure\Observability\SignalHandler;
use Sysell\Infrastructure\Observability\StructuredJsonLogger;
use Sysell\Infrastructure\Security\BcryptPasswordHasher;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;

final class StructuredJsonLoggerTest extends TestCase
{
    public function testLoggerEmiteJsonConRequestIdYRedactaSecretosRecursivamente(): void
    {
        // Arrange
        $logFile = sys_get_temp_dir() . '/sysell-unit-logger-' . uniqid() . '.log';
        $logger = new StructuredJsonLogger($logFile);

        // Act
        $line = $logger->log('info', 'req-1234', 'AUTH_LOGIN', [
            'username' => 'admin',
            'password' => 'SuperSecreto123!',
            'nested' => [
                'authorization' => 'Bearer abcdef',
                'token' => 'tok_999',
                'safe' => 'valor_normal',
            ],
        ]);
        $decoded = json_decode($line, true);
        @unlink($logFile);

        // Assert
        $this->assertIsArray($decoded);
        $this->assertSame('INFO', $decoded['level']);
        $this->assertSame('req-1234', $decoded['request_id']);
        $this->assertSame('[REDACTED]', $decoded['context']['password']);
        $this->assertSame('[REDACTED]', $decoded['context']['nested']['authorization']);
        $this->assertSame('[REDACTED]', $decoded['context']['nested']['token']);
        $this->assertSame('valor_normal', $decoded['context']['nested']['safe']);
        $this->assertStringNotContainsString('SuperSecreto123!', $line);
    }

    public function testSignalHandlerYTokensYHasher(): void
    {
        // Arrange
        $logFile = sys_get_temp_dir() . '/sysell-unit-sig-' . uniqid() . '.log';
        $logger = new StructuredJsonLogger($logFile);
        SignalHandler::register($logger);
        $hasher = new BcryptPasswordHasher();
        $tokens = new SanctumStyleTokenIssuer('secret_unit_key_32_characters_long');
        $usuario = new Usuario(1, 1, 'Admin', '40112233', 'admin', $hasher->hash('Admin1234!'), 'ADMINISTRADOR', 0, false, true);

        // Act
        $hashOk = $hasher->verify('Admin1234!', $usuario->passwordHash());
        $tok = $tokens->emitir($usuario, 'pos_token');
        $claims = $tokens->verificar($tok);
        $invalido = $tokens->verificar('token_malformado');
        $manipulado = $tokens->verificar($tok . 'x');
        $tokens->revocar($tok);
        $revocado = $tokens->verificar($tok);
        @unlink($logFile);

        // Assert
        $this->assertFalse(SignalHandler::isShuttingDown());
        SignalHandler::reset();
        $this->assertTrue($hashOk);
        $this->assertIsArray($claims);
        $this->assertSame(1, $claims['sub']);
        $this->assertNull($invalido);
        $this->assertNull($manipulado);
        $this->assertNull($revocado);
    }
}
