<?php

declare(strict_types=1);

namespace Edd\Shared;

use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;

final class EventEnvelope
{
    public function __construct(
        public readonly MessageId $messageId,
        public readonly CorrelationId $correlationId,
        public readonly string $eventType,
        public readonly string $version,
        public readonly string $payload,
        public readonly DateTimeImmutable $occurredAt,
    ) {
    }

    /**
     * @return array{messageId: string, correlationId: string, eventType: string, version: string, payload: string, occurredAt: string}
     */
    public function toArray(): array
    {
        return [
            'messageId' => $this->messageId->id,
            'correlationId' => $this->correlationId->id,
            'eventType' => $this->eventType,
            'version' => $this->version,
            'payload' => $this->payload,
            'occurredAt' => $this->occurredAt->format(DateTimeInterface::RFC3339),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            new MessageId(self::requireString($data, 'messageId')),
            new CorrelationId(self::requireString($data, 'correlationId')),
            self::requireString($data, 'eventType'),
            self::requireString($data, 'version'),
            self::requireString($data, 'payload'),
            new DateTimeImmutable(self::requireString($data, 'occurredAt')),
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
}
