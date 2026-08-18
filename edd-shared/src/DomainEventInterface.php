<?php

declare(strict_types=1);

namespace Edd\Shared;

interface DomainEventInterface
{
    public function eventType(): string;

    /**
     * @return array<string, mixed>
     */
    public function toPayload(): array;

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self;
}
