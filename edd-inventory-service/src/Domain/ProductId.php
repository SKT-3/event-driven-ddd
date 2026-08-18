<?php

declare(strict_types=1);

namespace Edd\InventoryService\Domain;

final class ProductId
{
    public function __construct(public readonly string $id)
    {
        if ($this->id === '') {
            throw new \RuntimeException('ProductId cannot be empty');
        }
    }
}
