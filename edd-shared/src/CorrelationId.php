<?php

declare(strict_types=1);

namespace Edd\Shared;

final class CorrelationId
{
    public function __construct(public readonly string $id)
    {
    }

    public static function generate(): self
    {
        return new self(bin2hex(random_bytes(16)));
    }

    public function __toString(): string
    {
        return $this->id;
    }
}
