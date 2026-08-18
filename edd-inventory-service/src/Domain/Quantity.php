<?php

declare(strict_types=1);

namespace Edd\InventoryService\Domain;

final class Quantity
{
    public function __construct(public readonly int $value)
    {
        if ($this->value < 1) {
            throw new \RuntimeException('Quantity must be at least 1');
        }
    }
}
