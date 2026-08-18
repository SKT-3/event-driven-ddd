<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application\Events;

use RuntimeException;

final class SagaPayload
{
    /**
     * @param array<string, mixed> $payload
     */
    public static function requireString(array $payload, string $key): string
    {
        if (!\array_key_exists($key, $payload) || !\is_string($payload[$key])) {
            throw new RuntimeException("Expected string for key '$key'");
        }

        return $payload[$key];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function requireInt(array $payload, string $key): int
    {
        if (!\array_key_exists($key, $payload) || !\is_int($payload[$key])) {
            throw new RuntimeException("Expected int for key '$key'");
        }

        return $payload[$key];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function requireFloat(array $payload, string $key): float
    {
        if (!\array_key_exists($key, $payload)) {
            throw new RuntimeException("Expected float for key '$key'");
        }

        $value = $payload[$key];

        if (\is_int($value)) {
            $value = (float) $value;
        }

        if (!\is_float($value)) {
            throw new RuntimeException("Expected float for key '$key'");
        }

        return $value;
    }
}
