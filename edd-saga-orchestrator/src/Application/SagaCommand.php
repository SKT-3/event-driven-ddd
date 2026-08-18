<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application;

use Edd\Shared\CorrelationId;
use RuntimeException;

final class SagaCommand
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly string $sagaId,
        public readonly string $type,
        public readonly array $payload,
        public readonly CorrelationId $correlationId,
    ) {
    }

    /**
     * @return array{sagaId: string, type: string, payload: array<string, mixed>, correlationId: string}
     */
    public function toArray(): array
    {
        return [
            'sagaId' => $this->sagaId,
            'type' => $this->type,
            'payload' => $this->payload,
            'correlationId' => $this->correlationId->id,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $sagaId = self::requireString($data, 'sagaId');
        $type = self::requireString($data, 'type');
        $payload = self::requireArray($data, 'payload');
        $correlationId = self::requireString($data, 'correlationId');

        return new self($sagaId, $type, $payload, new CorrelationId($correlationId));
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
