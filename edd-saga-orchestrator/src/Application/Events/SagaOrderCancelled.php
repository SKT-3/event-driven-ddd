<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application\Events;

/**
 * OrderCancelled as seen by the Saga orchestrator.
 *
 * @phpstan-type OrderCancelledPayload array{orderId: string, reason: string}
 */
final class SagaOrderCancelled
{
    /**
     * @param array<string, mixed> $originalPayload
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $reason,
        public readonly array $originalPayload,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            SagaPayload::requireString($payload, 'orderId'),
            SagaPayload::requireString($payload, 'reason'),
            $payload,
        );
    }

    /**
     * @return array{orderId: string, reason: string}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'reason' => $this->reason,
        ];
    }

    public function eventType(): string
    {
        return 'OrderCancelled';
    }
}
