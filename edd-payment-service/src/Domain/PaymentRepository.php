<?php

declare(strict_types=1);

namespace Edd\PaymentService\Domain;

interface PaymentRepository
{
    public function save(Payment $payment): void;

    public function findByOrderId(string $orderId): ?Payment;
}
