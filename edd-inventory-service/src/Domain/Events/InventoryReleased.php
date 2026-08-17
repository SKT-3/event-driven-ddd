<?php
declare(strict_types=1);

namespace Edd\InventoryService\Domain\Events;

use Edd\Shared\DomainEventInterface;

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

    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'productId' => $this->productId,
            'quantity' => $this->quantity,
            'reservationId' => $this->reservationId,
        ];
    }

    public static function fromPayload(array $payload): self
    {
        return new self(
            $payload['orderId'],
            $payload['productId'],
            $payload['quantity'],
            $payload['reservationId'],
        );
    }
}
