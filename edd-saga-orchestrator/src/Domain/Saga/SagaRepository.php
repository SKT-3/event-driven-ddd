<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Domain\Saga;

use Edd\Shared\SagaState;

interface SagaRepository
{
    public function add(SagaState $state): void;

    public function update(SagaState $state): void;

    public function findByOrderId(string $orderId): ?SagaState;
}
