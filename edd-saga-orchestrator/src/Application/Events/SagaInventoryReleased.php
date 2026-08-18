<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application\Events;

/**
 * InventoryReleased as seen by the Saga orchestrator.
 *
 * @phpstan-type InventoryReleasedPayload array{orderId: string, productId: string, quantity: int, reservationId: string}
 */
final class SagaInventoryReleased
{
    /**
     * @param array<string, mixed> $originalPayload
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $productId,
        public readonly int $quantity,
        public readonly string $reservationId,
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
            SagaPayload::requireString($payload, 'reservationId'),
            $payload,
        );
    }

    /**
     * @return array{orderId: string, productId: string, quantity: int, reservationId: string}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'productId' => $this->productId,
            'quantity' => $this->quantity,
            'reservationId' => $this->reservationId,
        ];
    }

    public function eventType(): string
    {
        return 'InventoryReleased';
    }
}
