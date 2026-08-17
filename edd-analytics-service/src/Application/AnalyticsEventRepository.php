<?php

declare(strict_types=1);

namespace Edd\AnalyticsService\Application;

interface AnalyticsEventRepository
{
    /**
     * @param array<string, mixed> $payload
     */
    public function save(string $messageId, string $source, string $detailType, array $payload, string $createdAt): void;
}
