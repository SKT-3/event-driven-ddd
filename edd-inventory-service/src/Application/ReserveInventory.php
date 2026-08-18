<?php

declare(strict_types=1);

namespace Edd\InventoryService\Application;

/**
 * @phpstan-type ReserveInventoryPayload array{orderId: string, productId: string, quantity: int}
 */
final class ReserveInventory
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $productId,
        public readonly int $quantity,
        public readonly string $correlationId,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload, string $correlationId): self
    {
        return new self(
            InventoryPayload::requireString($payload, 'orderId'),
            InventoryPayload::requireString($payload, 'productId'),
            InventoryPayload::requireInt($payload, 'quantity'),
            $correlationId,
        );
    }

    /**
     * @return array{orderId: string, productId: string, quantity: int, correlationId: string}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'productId' => $this->productId,
            'quantity' => $this->quantity,
            'correlationId' => $this->correlationId,
        ];
    }
}
