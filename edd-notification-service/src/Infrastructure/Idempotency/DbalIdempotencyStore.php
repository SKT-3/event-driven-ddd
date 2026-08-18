<?php

declare(strict_types=1);

namespace Edd\NotificationService\Infrastructure\Idempotency;

use Doctrine\DBAL\Connection;
use Edd\NotificationService\Infrastructure\Idempotency\IdempotencyStoreInterface;

final class DbalIdempotencyStore implements IdempotencyStoreInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function isProcessed(string $messageId, string $consumerName): bool
    {
        return (bool) $this->connection->fetchOne(
            'SELECT 1 FROM processed_messages WHERE message_id = ? AND consumer = ?',
            [$messageId, $consumerName]
        );
    }

    public function markProcessed(string $messageId, string $consumerName): void
    {
        $this->connection->insert('processed_messages', [
            'message_id' => $messageId,
            'consumer' => $consumerName,
            'processed_at' => (new \DateTimeImmutable())->format('c'),
        ]);
    }
}
