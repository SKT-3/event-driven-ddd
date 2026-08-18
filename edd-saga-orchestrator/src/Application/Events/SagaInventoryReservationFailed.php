<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application\Events;

/**
 * InventoryReservationFailed as seen by the Saga orchestrator.
 *
 * @phpstan-type InventoryReservationFailedPayload array{orderId: string, productId: string, quantity: int, reason: string}
 */
final class SagaInventoryReservationFailed
{
    /**
     * @param array<string, mixed> $originalPayload
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $productId,
        public readonly int $quantity,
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
            SagaPayload::requireString($payload, 'productId'),
            SagaPayload::requireInt($payload, 'quantity'),
            SagaPayload::requireString($payload, 'reason'),
            $payload,
        );
    }

    /**
     * @return array{orderId: string, productId: string, quantity: int, reason: string}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'productId' => $this->productId,
            'quantity' => $this->quantity,
            'reason' => $this->reason,
        ];
    }

    public function eventType(): string
    {
        return 'InventoryReservationFailed';
    }
}
