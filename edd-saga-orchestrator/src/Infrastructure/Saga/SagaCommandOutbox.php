<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Saga;

use Doctrine\DBAL\Connection;
use Edd\SagaOrchestrator\Application\SagaCommand;
use Edd\SagaOrchestrator\Infrastructure\Outbox\OutboxEntry;
use Edd\Shared\CorrelationId;
use Edd\Shared\MessageId;

final class SagaCommandOutbox
{
    public function __construct(private Connection $connection)
    {
    }

    public function append(SagaCommand $command, CorrelationId $correlationId): void
    {
        $entry = new OutboxEntry(
            MessageId::generate()->id,
            $command->type,
            '1.0',
            json_encode($command->toArray(), JSON_THROW_ON_ERROR),
            $correlationId->id,
            new \DateTimeImmutable(),
            false,
        );

        $this->connection->insert('outbox', [
            'id' => $entry->id,
            'event_type' => $entry->eventType,
            'version' => $entry->version,
            'payload' => $entry->payload,
            'correlation_id' => $entry->correlationId,
            'created_at' => $entry->createdAt->format('c'),
            'processed' => false,
        ], [
            'processed' => \Doctrine\DBAL\ParameterType::BOOLEAN,
        ]);
    }
}
