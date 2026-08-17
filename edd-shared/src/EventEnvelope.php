<?php
declare(strict_types=1);

namespace Edd\Shared;

final class EventEnvelope
{
    public function __construct(
        public readonly MessageId $messageId,
        public readonly CorrelationId $correlationId,
        public readonly string $eventType,
        public readonly string $version,
        public readonly string $payload,
        public readonly \DateTimeImmutable $occurredAt,
    ) {
    }

    public function toArray(): array
    {
        return [
            'messageId' => $this->messageId->id,
            'correlationId' => $this->correlationId->id,
            'eventType' => $this->eventType,
            'version' => $this->version,
            'payload' => $this->payload,
            'occurredAt' => $this->occurredAt->format(\DateTimeInterface::RFC3339),
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            new MessageId($data['messageId']),
            new CorrelationId($data['correlationId']),
            $data['eventType'],
            $data['version'],
            $data['payload'],
            new \DateTimeImmutable($data['occurredAt']),
        );
    }
}
