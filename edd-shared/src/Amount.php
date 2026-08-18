<?php

declare(strict_types=1);

namespace Edd\Shared;

final class Amount
{
    public function __construct(public readonly float $value)
    {
        if ($this->value <= 0.0) {
            throw new \RuntimeException('Amount must be greater than 0');
        }
    }
}
