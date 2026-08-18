<?php

declare(strict_types=1);

namespace Edd\InventoryService\Infrastructure\Schema;

final class Schema
{
    /**
     * @param array<string, string> $schema
     */
    public function __construct(
        public readonly string $eventType,
        public readonly string $version,
        public readonly array $schema,
    ) {
    }
}
