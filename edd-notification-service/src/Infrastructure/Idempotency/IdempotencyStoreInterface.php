<?php

declare(strict_types=1);

namespace Edd\NotificationService\Infrastructure\Idempotency;

interface IdempotencyStoreInterface
{
    public function isProcessed(string $messageId, string $consumerName): bool;

    public function markProcessed(string $messageId, string $consumerName): void;
}
