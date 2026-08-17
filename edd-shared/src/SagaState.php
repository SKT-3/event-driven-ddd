<?php
declare(strict_types=1);

namespace Edd\Shared;

final class SagaState
{
    public function __construct(
        public readonly string $sagaId,
        public readonly string $aggregateId,
        public SagaStatus $status,
        public readonly array $context,
        public int $version = 0,
    ) {
    }
}
