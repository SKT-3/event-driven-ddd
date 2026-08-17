<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain\Exception;

use Edd\Shared\Exception\DomainException;

final class InvalidStatusTransitionException extends DomainException
{
    public static function fromTo(string $from, string $to): self
    {
        return new self(sprintf('Invalid status transition from %s to %s', $from, $to));
    }
}
