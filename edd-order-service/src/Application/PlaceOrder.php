<?php

declare(strict_types=1);

namespace Edd\OrderService\Application;

use Edd\Shared\Amount;
use Edd\Shared\CustomerId;
use Edd\Shared\ProductId;
use Edd\Shared\Quantity;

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
