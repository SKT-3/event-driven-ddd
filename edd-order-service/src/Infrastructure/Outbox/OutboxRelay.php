<?php
declare(strict_types=1);

namespace Edd\OrderService\Infrastructure\Outbox;

use AsyncAws\EventBridge\EventBridgeClient;
use AsyncAws\Sns\SnsClient;
use AsyncAws\Sqs\SqsClient;
use Doctrine\DBAL\Connection;
use Edd\Shared\EventEnvelope;
use Edd\Shared\MessageId;
use Edd\Shared\SchemaRegistry;

final class OutboxRelay
{
    public function __construct(
        private Connection $connection,
        private SnsClient $sns,
        private SqsClient $sqs,
        private EventBridgeClient $eventBridge,
        private SchemaRegistry $schemaRegistry,
        private string $snsTopicArn,
        private string $sagaCommandsQueueUrl,
        private string $sagaRepliesQueueUrl,
        private string $eventBridgeBus,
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
                    new \Edd\Shared\CorrelationId($row['correlation_id']),
                    $row['event_type'],
                    $row['version'],
                    $row['payload'],
                    new \DateTimeImmutable($row['created_at']),
                );

                $message = json_encode($envelope->toArray(), JSON_THROW_ON_ERROR);
                $this->publish($row['event_type'], $message, $envelope->correlationId->id);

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

    private function publish(string $eventType, string $message, string $correlationId): void
    {
        if ($eventType === 'OrderPlaced') {
            $this->sqs->sendMessage([
                'QueueUrl' => $this->sagaCommandsQueueUrl,
                'MessageBody' => $message,
                'MessageAttributes' => [
                    'CorrelationId' => ['DataType' => 'String', 'StringValue' => $correlationId],
                ],
            ]);

            $this->eventBridge->putEvents([
                'Entries' => [
                    [
                        'Source' => 'order-service',
                        'DetailType' => 'OrderCreated',
                        'Detail' => $message,
                        'EventBusName' => $this->eventBridgeBus,
                    ],
                ],
            ]);
        }

        if (\in_array($eventType, ['OrderConfirmed', 'OrderCancelled'], true)) {
            $this->sqs->sendMessage([
                'QueueUrl' => $this->sagaRepliesQueueUrl,
                'MessageBody' => $message,
                'MessageAttributes' => [
                    'CorrelationId' => ['DataType' => 'String', 'StringValue' => $correlationId],
                ],
            ]);
        }

        $this->sns->publish([
            'TopicArn' => $this->snsTopicArn,
            'Message' => $message,
            'MessageAttributes' => [
                'CorrelationId' => ['DataType' => 'String', 'StringValue' => $correlationId],
            ],
        ]);
    }
}
