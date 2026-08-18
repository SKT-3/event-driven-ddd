<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Domain\Saga;

use Edd\SagaOrchestrator\Domain\Saga\SagaState;

interface SagaRepository
{
    public function add(SagaState $state): void;

    public function update(SagaState $state): void;

    public function getByOrderId(string $orderId): SagaState;
}
