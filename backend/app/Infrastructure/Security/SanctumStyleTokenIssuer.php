<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Security;

use Sysell\Domain\Auth\TokenIssuerInterface;
use Sysell\Domain\Auth\Usuario;

/**
 * Emisor stateless de tokens Sanctum-style firmados con HMAC-SHA256 (vigencia 8 h).
 */
final class SanctumStyleTokenIssuer implements TokenIssuerInterface
{
    /** @var array<string, true> */
    private array $revokedSignatures = [];

    /** @var array<int, string[]> */
    private array $signaturesByUser = [];

    public function __construct(
        private readonly string $secret
    ) {
    }

    public function emitir(Usuario $usuario, string $clientMode): string
    {
        $payload = [
            'jti' => bin2hex(random_bytes(8)),
            'sub' => $usuario->id(),
            'username' => $usuario->username(),
            'rol' => $usuario->rol(),
            'local_id' => $usuario->localId() ?? 1,
            'mode' => $clientMode,
            'iat' => time(),
            'exp' => time() + 28800,
        ];
        $encoded = $this->base64UrlEncode((string) json_encode($payload));
        $sig = $this->base64UrlEncode(hash_hmac('sha256', $encoded, $this->secret, true));
        $this->signaturesByUser[$usuario->id()][] = $sig;
        return $encoded . '.' . $sig;
    }

    public function verificar(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }
        [$encoded, $sig] = $parts;
        if (isset($this->revokedSignatures[$sig])) {
            return null;
        }
        $expected = $this->base64UrlEncode(hash_hmac('sha256', $encoded, $this->secret, true));
        if (!hash_equals($expected, $sig)) {
            return null;
        }
        $decoded = json_decode($this->base64UrlDecode($encoded), true);
        if (!is_array($decoded) || ($decoded['exp'] ?? 0) < time()) {
            return null;
        }
        return $decoded;
    }

    public function revocar(string $token): void
    {
        $parts = explode('.', $token);
        if (count($parts) === 2) {
            $this->revokedSignatures[$parts[1]] = true;
        }
    }

    public function revocarPorUsuario(int $usuarioId): void
    {
        foreach ($this->signaturesByUser[$usuarioId] ?? [] as $sig) {
            $this->revokedSignatures[$sig] = true;
        }
        unset($this->signaturesByUser[$usuarioId]);
    }

    private function base64UrlEncode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $encoded): string
    {
        $padded = str_pad(strtr($encoded, '-_', '+/'), strlen($encoded) % 4 === 0 ? strlen($encoded) : strlen($encoded) + 4 - (strlen($encoded) % 4), '=');
        return (string) base64_decode($padded, true);
    }
}
