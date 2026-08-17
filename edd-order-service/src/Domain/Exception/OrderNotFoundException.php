<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain\Exception;

use Edd\Shared\Exception\DomainException;

final class OrderNotFoundException extends DomainException
{
    public static function forId(string $orderId): self
    {
        return new self(sprintf('Order not found for id: %s', $orderId));
    }
}
