<?php

declare(strict_types=1);

namespace Edd\InventoryService\Application;

use Edd\InventoryService\Domain\ProductId;
use Edd\InventoryService\Domain\Quantity;

/**
 * @phpstan-type ReserveInventoryPayload array{orderId: string, productId: string, quantity: int}
 */
final class ReserveInventory
{
    public function __construct(
        public readonly string $orderId,
        public readonly ProductId $productId,
        public readonly Quantity $quantity,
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
            new ProductId(InventoryPayload::requireString($payload, 'productId')),
            new Quantity(InventoryPayload::requireInt($payload, 'quantity')),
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
            'productId' => $this->productId->id,
            'quantity' => $this->quantity->value,
            'correlationId' => $this->correlationId,
        ];
    }
}
