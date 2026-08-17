<?php
declare(strict_types=1);

namespace Edd\InventoryService\Application;

final class ReserveInventory
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $productId,
        public readonly int $quantity,
        public readonly string $correlationId,
    ) {
    }
}
