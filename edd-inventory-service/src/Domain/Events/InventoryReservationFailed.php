<?php
declare(strict_types=1);

namespace Edd\InventoryService\Domain\Events;

use Edd\Shared\DomainEventInterface;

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

    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'productId' => $this->productId,
            'quantity' => $this->quantity,
            'reason' => $this->reason,
        ];
    }

    public static function fromPayload(array $payload): self
    {
        return new self(
            $payload['orderId'],
            $payload['productId'],
            $payload['quantity'],
            $payload['reason'],
        );
    }
}
