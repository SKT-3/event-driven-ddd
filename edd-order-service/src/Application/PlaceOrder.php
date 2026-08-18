<?php

declare(strict_types=1);

namespace Edd\OrderService\Application;

final class PlaceOrder
{
    public function __construct(
        public readonly string $customerId,
        public readonly string $productId,
        public readonly int $quantity,
        public readonly float $amount,
        public readonly string $correlationId,
    ) {
    }
}
