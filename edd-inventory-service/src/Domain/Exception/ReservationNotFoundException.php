<?php

declare(strict_types=1);

namespace Edd\InventoryService\Domain\Exception;

use Edd\Shared\Exception\DomainException;

final class ReservationNotFoundException extends DomainException
{
    public static function forOrderId(string $orderId): self
    {
        return new self(sprintf('Reservation not found for order: %s', $orderId));
    }
}
