<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application\Events;

/**
 * OrderPlaced as seen by the Saga orchestrator.
 * This is a wire DTO, not a domain event.
 *
 * @phpstan-type OrderPlacedPayload array{orderId: string, customerId: string, productId: string, quantity: int, amount: float}
 */
final class SagaOrderPlaced
{
    /**
     * @param array<string, mixed> $originalPayload
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $customerId,
        public readonly string $productId,
        public readonly int $quantity,
        public readonly float $amount,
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
            SagaPayload::requireString($payload, 'customerId'),
            SagaPayload::requireString($payload, 'productId'),
            SagaPayload::requireInt($payload, 'quantity'),
            SagaPayload::requireFloat($payload, 'amount'),
            $payload,
        );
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

    public function eventType(): string
    {
        return 'OrderPlaced';
    }
}
