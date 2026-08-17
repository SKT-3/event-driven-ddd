<?php
declare(strict_types=1);

namespace Edd\Shared;

interface DomainEventInterface
{
    public function eventType(): string;

    public function toPayload(): array;

    public static function fromPayload(array $payload): self;
}
