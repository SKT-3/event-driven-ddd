<?php

declare(strict_types=1);

namespace Edd\InventoryService\Domain\Events;

use Edd\Shared\DomainEventInterface;

/**
 * @phpstan-type InventoryReservationFailedPayload array{orderId: string, productId: string, quantity: int, reason: string}
 */
final class InventoryReservationFailed implements DomainEventInterface
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $productId,
        public readonly int $quantity,
        public readonly string $reason,
    ) {
    }

    public function eventType(): string
    {
        return 'InventoryReservationFailed';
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

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            InventoryEventPayload::requireString($payload, 'orderId'),
            InventoryEventPayload::requireString($payload, 'productId'),
            InventoryEventPayload::requireInt($payload, 'quantity'),
            InventoryEventPayload::requireString($payload, 'reason'),
        );
    }
}
