<?php
declare(strict_types=1);

namespace Edd\PaymentService\Application;

final class RefundPayment
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $correlationId,
    ) {
    }
}
