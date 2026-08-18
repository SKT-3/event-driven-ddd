<?php

declare(strict_types=1);

namespace Edd\InventoryService\Infrastructure\Outbox;

use AsyncAws\Sqs\SqsClient;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Edd\InventoryService\Infrastructure\Schema\SchemaRegistry;
use Edd\Shared\CorrelationId;
use Edd\Shared\EventEnvelope;
use Edd\Shared\Json;
use Edd\Shared\MessageId;

final class OutboxRelay
{
    public function __construct(
        private Connection $connection,
        private SqsClient $sqs,
        private SchemaRegistry $schemaRegistry,
        private string $repliesQueueUrl,
    ) {
    }

    public function run(int $batchSize = 100): int
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, event_type, version, payload, correlation_id, created_at FROM outbox WHERE processed = false ORDER BY created_at ASC LIMIT ?',
            [$batchSize]
        );

        $sent = 0;
        foreach ($rows as $row) {
            $this->connection->beginTransaction();
            try {
                $id = $this->requireString($row, 'id');
                $eventType = $this->requireString($row, 'event_type');
                $version = $this->requireString($row, 'version');
                $payloadString = $this->requireString($row, 'payload');
                $correlationId = $this->requireString($row, 'correlation_id');
                $createdAt = $this->requireString($row, 'created_at');

                $payload = Json::decodeArray($payloadString);
                $this->schemaRegistry->requireValidation($payload, $eventType, $version);

                $envelope = new EventEnvelope(
                    new MessageId($id),
                    new CorrelationId($correlationId),
                    $eventType,
                    $version,
                    $payloadString,
                    new DateTimeImmutable($createdAt),
                );

                $message = Json::encode($envelope->toArray());

                $this->sqs->sendMessage([
                    'QueueUrl' => $this->repliesQueueUrl,
                    'MessageBody' => $message,
                    'MessageAttributes' => [
                        'CorrelationId' => ['DataType' => 'String', 'StringValue' => $envelope->correlationId->id],
                    ],
                ]);

                $this->connection->update('outbox', ['processed' => true], ['id' => $id], [
                    'processed' => \Doctrine\DBAL\ParameterType::BOOLEAN,
                    'id' => \Doctrine\DBAL\ParameterType::STRING,
                ]);
                $this->connection->commit();
                $sent++;
            } catch (\Throwable $e) {
                $this->connection->rollBack();
                throw $e;
            }
        }

        return $sent;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function requireString(array $row, string $key): string
    {
        if (!\array_key_exists($key, $row) || !\is_string($row[$key])) {
            throw new \RuntimeException("Expected string for key '$key'");
        }

        return $row[$key];
    }
}
