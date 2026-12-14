<?php

declare(strict_types=1);

namespace Sysell\Tests\Unit\Auth;

use PHPUnit\Framework\TestCase;
use Sysell\Domain\Auth\Usuario;
use Sysell\Infrastructure\Observability\StructuredJsonLogger;
use Sysell\Infrastructure\Security\SanctumStyleTokenIssuer;
use Sysell\Presentation\Http\Middleware\AuthenticatedActor;
use Sysell\Presentation\Http\Middleware\AuthTokenMiddleware;
use Sysell\Presentation\Http\Middleware\CheckRoleMiddleware;
use Sysell\Presentation\Http\Middleware\ForbiddenException;
use Sysell\Presentation\Http\Middleware\LocalIsolationGuard;
use Sysell\Presentation\Http\Middleware\UnauthenticatedException;
use Sysell\Presentation\Http\RequestContext;

final class RbacMiddlewareTest extends TestCase
{
    private string $logFile;
    private StructuredJsonLogger $logger;

    protected function setUp(): void
    {
        $this->logFile = sys_get_temp_dir() . '/sysell-rbac-unit-' . uniqid() . '.log';
        $this->logger = new StructuredJsonLogger($this->logFile);
    }

    protected function tearDown(): void
    {
        @unlink($this->logFile);
    }

    public function testAuthTokenMiddlewareExtraeBearerYCookieYRechazaSinToken(): void
    {
        // Arrange
        $issuer = new SanctumStyleTokenIssuer('rbac_unit_secret_32_characters_ok');
        $admin = new Usuario(1, 1, 'Admin', '40112233', 'admin', 'hash', Usuario::ROL_ADMINISTRADOR, 0, false, true);
        $bearerTok = $issuer->emitir($admin, 'pos_token');
        $cookieTok = $issuer->emitir($admin, 'spa_cookie');
        $middleware = new AuthTokenMiddleware($issuer);

        // Act
        $fromBearer = $middleware->authenticate(new RequestContext('r1', 'GET', '/api/v1/usuarios', [], [], [
            'authorization' => 'Bearer ' . $bearerTok,
        ]));
        $fromCookie = $middleware->authenticate(new RequestContext('r2', 'GET', '/api/v1/usuarios', [], [], [
            'cookie' => 'other=1; laravel_session=' . urlencode($cookieTok),
        ]));

        // Assert
        $this->assertSame(1, $fromBearer->usuarioId);
        $this->assertSame('bearer', $fromBearer->authSource);
        $this->assertTrue($fromBearer->esAdministrador());
        $this->assertSame('cookie', $fromCookie->authSource);

        $this->expectException(UnauthenticatedException::class);
        $middleware->authenticate(new RequestContext('r3', 'GET', '/api/v1/usuarios'));
    }

    public function testCheckRoleRechazaVendedorEnOperacionSoloAdministradorYRegistraLog(): void
    {
        // Arrange
        $checkRole = new CheckRoleMiddleware($this->logger);
        $admin = new AuthenticatedActor(1, 'admin', Usuario::ROL_ADMINISTRADOR, 1, 'bearer', 'tok');
        $vendedor = new AuthenticatedActor(2, 'vendedor1', Usuario::ROL_VENDEDOR, 1, 'bearer', 'tok');

        // Act & Assert: admin pasa, vendedor pasa en POS, vendedor falla 403 en admin
        $checkRole->requireAdmin($admin, 'rid-ok', '/api/v1/usuarios');
        $checkRole->requireRoles($vendedor, [Usuario::ROL_ADMINISTRADOR, Usuario::ROL_VENDEDOR], 'rid-pos', '/api/v1/ventas');

        try {
            $checkRole->requireAdmin($vendedor, 'rid-deny', '/api/v1/usuarios');
            $this->fail('Debió rechazar con ForbiddenException');
        } catch (ForbiddenException $e) {
            $this->assertStringContainsString('Acceso denegado', $e->getMessage());
        }

        $logs = (string) file_get_contents($this->logFile);
        $this->assertStringContainsString('RBAC_ACCESS_DENIED', $logs);
        $this->assertStringContainsString('rid-deny', $logs);
    }

    public function testLocalIsolationGuardPermiteAdminMultiLocalYBloqueaBypassIdorDeVendedor(): void
    {
        // Arrange
        $guard = new LocalIsolationGuard($this->logger);
        $adminL1 = new AuthenticatedActor(1, 'admin', Usuario::ROL_ADMINISTRADOR, 1, 'bearer', 'tok');
        $vendedorL1 = new AuthenticatedActor(2, 'vendedor1', Usuario::ROL_VENDEDOR, 1, 'bearer', 'tok');

        // Act & Assert: Admin opera en L1 y L2; Vendedor L1 opera en L1 o null -> 1
        $this->assertSame(2, $guard->resolveEffectiveLocalId($adminL1, 2, 'rid-a', '/api/v1/ventas'));
        $this->assertSame(1, $guard->resolveEffectiveLocalId($vendedorL1, null, 'rid-v1', '/api/v1/ventas'));
        $this->assertSame(1, $guard->resolveEffectiveLocalId($vendedorL1, 1, 'rid-v2', '/api/v1/ventas'));
        $this->assertTrue($vendedorL1->perteneceALocal(1));
        $this->assertFalse($vendedorL1->perteneceALocal(2));

        // Act & Assert: Vendedor L1 intenta operar en L2 -> 403 + log LOCAL_ISOLATION_DENIED
        try {
            $guard->resolveEffectiveLocalId($vendedorL1, 2, 'rid-idor', '/api/v1/ventas');
            $this->fail('Debió bloquear bypass de local_id');
        } catch (ForbiddenException $e) {
            $this->assertStringContainsString('local asignado', $e->getMessage());
        }

        $logs = (string) file_get_contents($this->logFile);
        $this->assertStringContainsString('LOCAL_ISOLATION_DENIED', $logs);
        $this->assertStringContainsString('rid-idor', $logs);
    }
}
