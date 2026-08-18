<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain;

use Edd\Shared\AggregateId;
use Ramsey\Uuid\Uuid;

final class OrderId extends AggregateId
{
    public function __construct(string $id)
    {
        if (!Uuid::isValid($id)) {
            throw new \RuntimeException('OrderId must be a valid UUID');
        }

        parent::__construct($id);
    }
}
