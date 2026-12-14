<?php

declare(strict_types=1);

namespace Sysell\Presentation\Http;

final class JsonResponse
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly array $payload,
        public readonly array $headers = []
    ) {
    }

    /**
     * @param mixed $data
     * @param array<string, int>|null $meta
     * @param array<string, mixed>|null $errors
     */
    public static function standard(
        int $statusCode,
        string $requestId,
        mixed $data,
        string $message,
        ?array $errors = null,
        ?array $meta = null,
        array $extraHeaders = []
    ): self {
        $payload = [
            'request_id' => $requestId,
            'data' => $data,
        ];
        if ($meta !== null) {
            $payload['meta'] = $meta;
        }
        $payload['message'] = $message;
        $payload['errors'] = $errors;

        $headers = array_merge([
            'Content-Type' => 'application/json; charset=utf-8',
            'X-Request-Id' => $requestId,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store',
        ], $extraHeaders);

        return new self($statusCode, $payload, $headers);
    }

    public static function health(
        int $statusCode,
        string $requestId,
        string $status,
        string $dbState,
        string $runtimeState = 'ok'
    ): self
    {
        return new self(
            $statusCode,
            [
                'request_id' => $requestId,
                'status' => $status,
                'service' => 'sysell-api',
                'checks' => [
                    'runtime' => $runtimeState,
                    'database' => $dbState,
                ],
                'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            ],
            [
                'Content-Type' => 'application/json; charset=utf-8',
                'X-Request-Id' => $requestId,
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function send(): void
    {
        http_response_code($this->statusCode);
        foreach ($this->headers as $name => $value) {
            header(sprintf('%s: %s', $name, $value));
        }
        echo (string) json_encode($this->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
