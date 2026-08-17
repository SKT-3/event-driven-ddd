<?php
declare(strict_types=1);

namespace Edd\OrderService\Application;

final class ConfirmOrder
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $correlationId,
    ) {
    }
}
