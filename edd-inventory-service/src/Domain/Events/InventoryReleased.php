<?php

declare(strict_types=1);

namespace Edd\InventoryService\Domain\Events;

use Edd\Shared\DomainEventInterface;

/**
 * @phpstan-type InventoryReleasedPayload array{orderId: string, productId: string, quantity: int, reservationId: string}
 */
final class InventoryReleased implements DomainEventInterface
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $productId,
        public readonly int $quantity,
        public readonly string $reservationId,
    ) {
    }

    public function eventType(): string
    {
        return 'InventoryReleased';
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

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            InventoryEventPayload::requireString($payload, 'orderId'),
            InventoryEventPayload::requireString($payload, 'productId'),
            InventoryEventPayload::requireInt($payload, 'quantity'),
            InventoryEventPayload::requireString($payload, 'reservationId'),
        );
    }
}
