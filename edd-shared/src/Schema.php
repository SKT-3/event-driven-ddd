<?php
declare(strict_types=1);

namespace Edd\Shared;

final class Schema
{
    public function __construct(
        public readonly string $eventType,
        public readonly string $version,
        public readonly array $schema,
    ) {
    }
}
