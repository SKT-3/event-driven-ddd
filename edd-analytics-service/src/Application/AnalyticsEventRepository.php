<?php

declare(strict_types=1);

namespace Edd\AnalyticsService\Application;

interface AnalyticsEventRepository
{
    /**
     * @param array<string, mixed> $payload
     */
    public function add(string $messageId, string $source, string $detailType, array $payload, string $createdAt): void;
}
