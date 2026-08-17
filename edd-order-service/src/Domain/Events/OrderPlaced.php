<?php
declare(strict_types=1);

namespace Edd\OrderService\Domain\Events;

use Edd\Shared\DomainEventInterface;

final class OrderPlaced implements DomainEventInterface
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $customerId,
        public readonly string $productId,
        public readonly int $quantity,
        public readonly float $amount,
    ) {
    }

    public function eventType(): string
    {
        return 'OrderPlaced';
    }

    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'customerId' => $this->customerId,
            'productId' => $this->productId,
            'quantity' => $this->quantity,
            'amount' => $this->amount,
        ];
    }

    public static function fromPayload(array $payload): self
    {
        return new self(
            $payload['orderId'],
            $payload['customerId'],
            $payload['productId'],
            $payload['quantity'],
            $payload['amount'],
        );
    }
}
