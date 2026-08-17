<?php

declare(strict_types=1);

namespace Edd\NotificationService\Application;

interface NotificationRepository
{
    /**
     * @param array<string, mixed> $content
     */
    public function save(string $messageId, array $content, string $status, string $createdAt): void;
}
