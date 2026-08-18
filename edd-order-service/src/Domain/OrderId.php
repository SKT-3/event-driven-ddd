<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain;

use Ramsey\Uuid\Uuid;

final class OrderId
{
    public function __construct(public readonly string $id)
    {
        if (!Uuid::isValid($this->id)) {
            throw new \RuntimeException('OrderId must be a valid UUID');
        }
    }

    public static function generate(): self
    {
        return new self(Uuid::uuid4()->toString());
    }

    public function __toString(): string
    {
        return $this->id;
    }
}
