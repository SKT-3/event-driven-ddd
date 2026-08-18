<?php

declare(strict_types=1);

namespace Edd\OrderService\Application;

use Edd\OrderService\Domain\Amount;
use Edd\OrderService\Domain\CustomerId;
use Edd\OrderService\Domain\ProductId;
use Edd\OrderService\Domain\Quantity;

final class PlaceOrder
{
    public function __construct(
        public readonly CustomerId $customerId,
        public readonly ProductId $productId,
        public readonly Quantity $quantity,
        public readonly Amount $amount,
        public readonly string $correlationId,
    ) {
    }
}
