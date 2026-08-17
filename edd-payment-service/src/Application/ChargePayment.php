<?php
declare(strict_types=1);

namespace Edd\PaymentService\Application;

final class ChargePayment
{
    public function __construct(
        public readonly string $orderId,
        public readonly float $amount,
        public readonly string $correlationId,
    ) {
    }
}
