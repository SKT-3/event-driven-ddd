<?php

declare(strict_types=1);

namespace Edd\InventoryService\Domain\Events;

use RuntimeException;

final class InventoryEventPayload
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
}
