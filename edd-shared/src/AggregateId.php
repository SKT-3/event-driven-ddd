<?php

declare(strict_types=1);

namespace Edd\Shared;

use Ramsey\Uuid\Uuid;

/**
 * @phpstan-consistent-constructor
 */
class AggregateId
{
    public function __construct(public readonly string $id)
    {
    }

    public static function generate(): static
    {
        return new static(Uuid::uuid4()->toString());
    }

    public function __toString(): string
    {
        return $this->id;
    }
}
