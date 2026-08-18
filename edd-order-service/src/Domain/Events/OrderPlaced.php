<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain\Events;

use Edd\Shared\DomainEventInterface;

/**
 * @phpstan-type OrderPlacedPayload array{orderId: string, customerId: string, productId: string, quantity: int, amount: float}
 */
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

    /**
     * @return array{orderId: string, customerId: string, productId: string, quantity: int, amount: float}
     */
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

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            OrderEventPayload::requireString($payload, 'orderId'),
            OrderEventPayload::requireString($payload, 'customerId'),
            OrderEventPayload::requireString($payload, 'productId'),
            OrderEventPayload::requireInt($payload, 'quantity'),
            OrderEventPayload::requireFloat($payload, 'amount'),
        );
    }
}
