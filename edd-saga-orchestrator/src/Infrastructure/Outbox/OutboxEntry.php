<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Outbox;

final class OutboxEntry
{
    public function __construct(
        public readonly string $id,
        public readonly string $eventType,
        public readonly string $version,
        public readonly string $payload,
        public readonly string $correlationId,
        public readonly \DateTimeImmutable $createdAt,
        public bool $processed = false,
    ) {
    }
}
