<?php
declare(strict_types=1);

namespace Edd\Shared;

final class SagaCommand
{
    public function __construct(
        public readonly string $sagaId,
        public readonly string $type,
        public readonly array $payload,
        public readonly CorrelationId $correlationId,
    ) {
    }

    public function toArray(): array
    {
        return [
            'sagaId' => $this->sagaId,
            'type' => $this->type,
            'payload' => $this->payload,
            'correlationId' => $this->correlationId->id,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            $data['sagaId'],
            $data['type'],
            $data['payload'],
            new CorrelationId($data['correlationId']),
        );
    }
}
