<?php

declare(strict_types=1);

namespace Edd\PaymentService\Domain\Exception;

use Edd\Shared\Exception\DomainException;

final class PaymentNotFoundException extends DomainException
{
    public static function forOrderId(string $orderId): self
    {
        return new self(sprintf('Payment not found for order: %s', $orderId));
    }
}
