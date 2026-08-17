<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Saga;

use Doctrine\DBAL\Connection;
use Edd\Shared\SagaState;
use Edd\Shared\SagaStatus;
use Edd\SagaOrchestrator\Domain\Saga\SagaRepository;

final class DbalSagaRepository implements SagaRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function add(SagaState $state): void
    {
        $this->connection->insert('saga', [
            'id' => $state->sagaId,
            'aggregate_id' => $state->aggregateId,
            'status' => $state->status->value,
            'context' => json_encode($state->context, JSON_THROW_ON_ERROR),
            'version' => $state->version,
            'created_at' => (new \DateTimeImmutable())->format('c'),
            'updated_at' => (new \DateTimeImmutable())->format('c'),
        ]);
    }

    public function update(SagaState $state): void
    {
        $this->connection->update('saga', [
            'aggregate_id' => $state->aggregateId,
            'status' => $state->status->value,
            'context' => json_encode($state->context, JSON_THROW_ON_ERROR),
            'version' => $state->version,
            'updated_at' => (new \DateTimeImmutable())->format('c'),
        ], ['id' => $state->sagaId]);
    }

    public function findByOrderId(string $orderId): ?SagaState
    {
        $row = $this->connection->fetchAssociative(
            'SELECT id, aggregate_id, status, context, version FROM saga WHERE aggregate_id = ? ORDER BY created_at DESC LIMIT 1',
            [$orderId]
        );

        if (!$row) {
            return null;
        }

        return new SagaState(
            $row['id'],
            $row['aggregate_id'],
            SagaStatus::from($row['status']),
            json_decode($row['context'], true, 512, JSON_THROW_ON_ERROR),
            (int) $row['version'],
        );
    }
}
