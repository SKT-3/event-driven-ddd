<?php

declare(strict_types=1);

namespace Edd\Shared;

final class ProcessedMessageId
{
    public function __construct(public readonly string $id)
    {
    }

    public function __toString(): string
    {
        return $this->id;
    }
}
