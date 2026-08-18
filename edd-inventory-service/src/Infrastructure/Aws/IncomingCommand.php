<?php

declare(strict_types=1);

namespace Edd\InventoryService\Infrastructure\Aws;

use RuntimeException;

/**
 * Local representation of a saga command received on the wire.
 * The inventory service owns this contract; it does not depend on the saga orchestrator's classes.
 */
final class IncomingCommand
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly string $sagaId,
        public readonly string $type,
        public readonly array $payload,
        public readonly string $correlationId,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::requireString($data, 'sagaId'),
            self::requireString($data, 'type'),
            self::requireArray($data, 'payload'),
            self::requireString($data, 'correlationId'),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function requireString(array $data, string $key): string
    {
        if (!\array_key_exists($key, $data) || !\is_string($data[$key])) {
            throw new RuntimeException("Expected string for key '$key'");
        }

        return $data[$key];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function requireArray(array $data, string $key): array
    {
        if (!\array_key_exists($key, $data)) {
            throw new RuntimeException("Expected array for key '$key'");
        }

        $value = $data[$key];
        if (!\is_array($value)) {
            throw new RuntimeException("Expected array for key '$key'");
        }

        $result = [];
        foreach ($value as $k => $v) {
            if (!\is_string($k)) {
                throw new RuntimeException('Expected payload keys to be strings');
            }
            $result[$k] = $v;
        }

        return $result;
    }
}
