<?php

declare(strict_types=1);

namespace Edd\OrderService\Application;

use RuntimeException;

final class OrderPayload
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
}
