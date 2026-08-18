<?php

declare(strict_types=1);

namespace Edd\PaymentService\Domain;

final class Amount
{
    public readonly float $value;

    public function __construct(int|float $value)
    {
        $this->value = (float) $value;

        if ($this->value <= 0.0) {
            throw new \RuntimeException('Amount must be greater than 0');
        }
    }
}
