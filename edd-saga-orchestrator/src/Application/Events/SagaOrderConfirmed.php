<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application\Events;

/**
 * OrderConfirmed as seen by the Saga orchestrator.
 *
 * @phpstan-type OrderConfirmedPayload array{orderId: string}
 */
final class SagaOrderConfirmed
{
    /**
     * @param array<string, mixed> $originalPayload
     */
    public function __construct(
        public readonly string $orderId,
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
            $payload,
        );
    }

    /**
     * @return array{orderId: string}
     */
    public function toPayload(): array
    {
        return ['orderId' => $this->orderId];
    }

    public function eventType(): string
    {
        return 'OrderConfirmed';
    }
}
