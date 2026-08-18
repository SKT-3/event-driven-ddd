<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain;

final class CustomerId
{
    public function __construct(public readonly string $id)
    {
        if ($this->id === '') {
            throw new \RuntimeException('CustomerId cannot be empty');
        }
    }
}
