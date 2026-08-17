<?php

declare(strict_types=1);

namespace Edd\AnalyticsService\Infrastructure\Database;

use Doctrine\DBAL\Connection;
use Edd\AnalyticsService\Application\AnalyticsEventRepository;

final class DbalAnalyticsEventRepository implements AnalyticsEventRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function save(string $messageId, string $source, string $detailType, array $payload, string $createdAt): void
    {
        $this->connection->insert('analytics_events', [
            'id' => $messageId,
            'source' => $source,
            'detail_type' => $detailType,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'created_at' => $createdAt,
        ]);
    }
}
