<?php

declare(strict_types=1);

namespace Sysell\Presentation\Http\Middleware;

use Sysell\Domain\Auth\TokenIssuerInterface;
use Sysell\Presentation\Http\RequestContext;

/**
 * Middleware de autenticación dual Sanctum (Authorization: Bearer / Cookie laravel_session).
 */
final class AuthTokenMiddleware
{
    public function __construct(
        private readonly TokenIssuerInterface $tokenIssuer
    ) {
    }

    public function authenticate(RequestContext $req): AuthenticatedActor
    {
        $extracted = $this->extractToken($req);
        if ($extracted === null) {
            throw new UnauthenticatedException('Token inválido o ausente.');
        }

        $claims = $this->tokenIssuer->verificar($extracted['token']);
        if ($claims === null || !isset($claims['sub'], $claims['rol'])) {
            throw new UnauthenticatedException('Sesión expirada o firma inválida.');
        }

        return new AuthenticatedActor(
            (int) $claims['sub'],
            (string) ($claims['username'] ?? ''),
            (string) $claims['rol'],
            (int) ($claims['local_id'] ?? 1),
            $extracted['source'],
            $extracted['token']
        );
    }

    /**
     * @return array{token: string, source: 'bearer'|'cookie'}|null
     */
    private function extractToken(RequestContext $req): ?array
    {
        $auth = $req->header('authorization');
        if ($auth !== null && preg_match('/^Bearer\s+(.+)$/i', trim($auth), $m) === 1) {
            $token = trim($m[1]);
            if ($token !== '') {
                return ['token' => $token, 'source' => 'bearer'];
            }
        }

        $cookieHeader = $req->header('cookie');
        if ($cookieHeader !== null && preg_match('/(?:^|;\s*)laravel_session=([^;]+)/', $cookieHeader, $m) === 1) {
            $cookieToken = urldecode(trim($m[1]));
            if ($cookieToken !== '') {
                return ['token' => $cookieToken, 'source' => 'cookie'];
            }
        }

        return null;
    }
}
