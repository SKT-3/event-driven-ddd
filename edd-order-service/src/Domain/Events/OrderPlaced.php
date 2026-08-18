<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain\Events;

use Edd\OrderService\Domain\Amount;
use Edd\OrderService\Domain\CustomerId;
use Edd\OrderService\Domain\OrderId;
use Edd\OrderService\Domain\ProductId;
use Edd\OrderService\Domain\Quantity;
use Edd\Shared\DomainEventInterface;

/**
 * @phpstan-type OrderPlacedPayload array{orderId: string, customerId: string, productId: string, quantity: int, amount: float}
 */
final class OrderPlaced implements DomainEventInterface
{
    public function __construct(
        public readonly OrderId $orderId,
        public readonly CustomerId $customerId,
        public readonly ProductId $productId,
        public readonly Quantity $quantity,
        public readonly Amount $amount,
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
            'orderId' => $this->orderId->id,
            'customerId' => $this->customerId->id,
            'productId' => $this->productId->id,
            'quantity' => $this->quantity->value,
            'amount' => $this->amount->value,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            new OrderId(OrderEventPayload::requireString($payload, 'orderId')),
            new CustomerId(OrderEventPayload::requireString($payload, 'customerId')),
            new ProductId(OrderEventPayload::requireString($payload, 'productId')),
            new Quantity(OrderEventPayload::requireInt($payload, 'quantity')),
            new Amount(OrderEventPayload::requireFloat($payload, 'amount')),
        );
    }
}
