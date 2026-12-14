<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Observability;

/**
 * Logger estructurado 12-Factor hacia stdout/archivo con request_id y enmascaramiento [REDACTED].
 */
final class StructuredJsonLogger
{
    /** @var string[] */
    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'password_confirmacion',
        'new_password',
        'token',
        'authorization',
        'secret',
        'cookie',
    ];

    private readonly string $target;

    public function __construct(?string $target = null)
    {
        $envTarget = getenv('SYSELL_LOG_FILE');
        $this->target = $target ?? (($envTarget !== false && $envTarget !== '') ? $envTarget : 'php://stdout');
    }

    /**
     * @param array<string, mixed> $context
     */
    public function log(string $level, string $requestId, string $event, array $context = []): string
    {
        $payload = [
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'level' => strtoupper($level),
            'service' => 'sysell-api',
            'request_id' => $requestId,
            'event' => $event,
            'context' => $this->redact($context),
        ];

        $line = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        @file_put_contents($this->target, $line, FILE_APPEND);
        return $line;
    }

    /**
     * @param array<string|int, mixed> $data
     * @return array<string|int, mixed>
     */
    public function redact(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            $normalized = strtolower((string) $key);
            if ($this->isSensitiveKey($normalized)) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }
            if (is_array($value)) {
                $sanitized[$key] = $this->redact($value);
                continue;
            }
            $sanitized[$key] = $value;
        }
        return $sanitized;
    }

    private function isSensitiveKey(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if (str_contains($key, $sensitive)) {
                return true;
            }
        }
        return false;
    }
}
