<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Domain\Exception;

use Edd\Shared\Exception\DomainException;

final class SagaNotFoundException extends DomainException
{
    public static function forOrderId(string $orderId): self
    {
        return new self(sprintf('Saga not found for order: %s', $orderId));
    }
}
