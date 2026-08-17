<?php
declare(strict_types=1);

namespace Edd\PaymentService\Infrastructure\Outbox;

use AsyncAws\Sqs\SqsClient;
use Doctrine\DBAL\Connection;
use Edd\Shared\CorrelationId;
use Edd\Shared\EventEnvelope;
use Edd\Shared\MessageId;
use Edd\Shared\SchemaRegistry;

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
                $payload = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
                $this->schemaRegistry->requireValidation($payload, $row['event_type'], $row['version']);

                $envelope = new EventEnvelope(
                    new MessageId($row['id']),
                    new CorrelationId($row['correlation_id']),
                    $row['event_type'],
                    $row['version'],
                    $row['payload'],
                    new \DateTimeImmutable($row['created_at']),
                );

                $message = json_encode($envelope->toArray(), JSON_THROW_ON_ERROR);

                $this->sqs->sendMessage([
                    'QueueUrl' => $this->repliesQueueUrl,
                    'MessageBody' => $message,
                    'MessageAttributes' => [
                        'CorrelationId' => ['DataType' => 'String', 'StringValue' => $envelope->correlationId->id],
                    ],
                ]);

                $this->connection->update('outbox', ['processed' => true], ['id' => $row['id']], [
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
}
