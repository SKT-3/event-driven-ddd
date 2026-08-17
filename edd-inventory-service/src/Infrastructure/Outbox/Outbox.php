<?php
declare(strict_types=1);

namespace Edd\InventoryService\Infrastructure\Outbox;

use Doctrine\DBAL\Connection;
use Edd\Shared\CorrelationId;
use Edd\Shared\DomainEventInterface;
use Edd\Shared\MessageId;
use Edd\Shared\OutboxEntry;

final class Outbox
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    public function append(DomainEventInterface $event, CorrelationId $correlationId): void
    {
        $entry = new OutboxEntry(
            MessageId::generate()->id,
            $event->eventType(),
            '1.0',
            json_encode($event->toPayload(), JSON_THROW_ON_ERROR),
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
