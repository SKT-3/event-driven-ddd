<?php
declare(strict_types=1);

namespace Edd\InventoryService\Application;

final class ReleaseInventory
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $correlationId,
    ) {
    }
}
