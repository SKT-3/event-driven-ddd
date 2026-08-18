<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Schema;

use RuntimeException;

class SchemaRegistry
{
    /** @var array<string, Schema> */
    private array $schemas = [];

    public function register(Schema $schema): void
    {
        $this->schemas["{$schema->eventType}:{$schema->version}"] = $schema;
    }

    public function get(string $eventType, string $version): ?Schema
    {
        return $this->schemas["$eventType:$version"] ?? null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function validate(array $payload, string $eventType, string $version): bool
    {
        $schema = $this->get($eventType, $version);

        if ($schema === null) {
            return false;
        }

        foreach ($schema->schema as $key => $type) {
            if (!\array_key_exists($key, $payload)) {
                return false;
            }

            $value = $payload[$key];

            $ok = match ($type) {
                'string' => \is_string($value),
                'int' => \is_int($value),
                'float' => \is_float($value) || \is_int($value),
                'bool' => \is_bool($value),
                'array' => \is_array($value),
                default => \is_string($value),
            };

            if (!$ok) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function requireValidation(array $payload, string $eventType, string $version): void
    {
        if (!$this->validate($payload, $eventType, $version)) {
            throw new RuntimeException("Event $eventType v$version does not match registered schema");
        }
    }
}
