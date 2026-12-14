<?php

declare(strict_types=1);

namespace Sysell\Infrastructure\Observability;

/**
 * Manejo limpio de señales POSIX (SIGTERM / SIGINT) — 12-Factor IX (Disposability).
 */
final class SignalHandler
{
    private static bool $shuttingDown = false;

    public static function register(?StructuredJsonLogger $logger = null): void
    {
        self::$shuttingDown = false;
        if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
            pcntl_async_signals(true);
            $callback = static function (int $signal) use ($logger): void {
                self::markShuttingDown($logger, $signal);
            };
            @pcntl_signal(SIGTERM, $callback);
            @pcntl_signal(SIGINT, $callback);
        }
    }

    public static function markShuttingDown(?StructuredJsonLogger $logger = null, int $signal = 15): void
    {
        self::$shuttingDown = true;
        $logger?->log('INFO', 'lifecycle', 'SIGNAL_RECEIVED_GRACEFUL_SHUTDOWN', ['signal' => $signal]);
    }

    public static function isShuttingDown(): bool
    {
        return self::$shuttingDown;
    }

    public static function reset(): void
    {
        self::$shuttingDown = false;
    }
}
