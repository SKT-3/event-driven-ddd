<?php

declare(strict_types=1);

namespace Edd\OrderService\Infrastructure\Outbox;

use AsyncAws\EventBridge\EventBridgeClient;
use AsyncAws\Sns\SnsClient;
use AsyncAws\Sqs\SqsClient;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Edd\OrderService\Infrastructure\Schema\SchemaRegistry;
use Edd\Shared\CorrelationId;
use Edd\Shared\EventEnvelope;
use Edd\Shared\Json;
use Edd\Shared\MessageId;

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
                $this->publish($eventType, $message, $envelope->correlationId->id);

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

            $this->putEventBridge($eventType, $message);
        }

        if (\in_array($eventType, ['OrderConfirmed', 'OrderCancelled'], true)) {
            $this->sqs->sendMessage([
                'QueueUrl' => $this->sagaRepliesQueueUrl,
                'MessageBody' => $message,
                'MessageAttributes' => [
                    'CorrelationId' => ['DataType' => 'String', 'StringValue' => $correlationId],
                ],
            ]);

            $this->putEventBridge($eventType, $message);
        }

        $this->sns->publish([
            'TopicArn' => $this->snsTopicArn,
            'Message' => $message,
            'MessageAttributes' => [
                'CorrelationId' => ['DataType' => 'String', 'StringValue' => $correlationId],
            ],
        ]);
    }

    private function putEventBridge(string $detailType, string $message): void
    {
        $this->eventBridge->putEvents([
            'Entries' => [
                [
                    'Source' => 'order-service',
                    'DetailType' => $detailType,
                    'Detail' => $message,
                    'EventBusName' => $this->eventBridgeBus,
                ],
            ],
        ]);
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
