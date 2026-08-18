<?php

declare(strict_types=1);

namespace Edd\Shared;

interface OutboxStoreInterface
{
    /** @return array<OutboxEntry> */
    public function pending(int $limit = 100): array;

    public function append(OutboxEntry $entry): void;

    public function markProcessed(string $id): void;
}
