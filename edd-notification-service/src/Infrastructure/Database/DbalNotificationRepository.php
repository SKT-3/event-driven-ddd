<?php

declare(strict_types=1);

namespace Edd\NotificationService\Infrastructure\Database;

use Doctrine\DBAL\Connection;
use Edd\NotificationService\Application\NotificationRepository;

final class DbalNotificationRepository implements NotificationRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function save(string $messageId, array $content, string $status, string $createdAt): void
    {
        $this->connection->insert('notifications', [
            'id' => $messageId,
            'content' => $content,
            'status' => $status,
            'created_at' => $createdAt,
        ], [
            'content' => 'json',
        ]);
    }
}
