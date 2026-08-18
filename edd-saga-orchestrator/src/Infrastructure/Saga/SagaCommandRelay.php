<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Saga;

use AsyncAws\Sqs\SqsClient;
use Doctrine\DBAL\Connection;
use Edd\SagaOrchestrator\Application\SagaCommand;
use Edd\Shared\Json;

final class SagaCommandRelay
{
    public function __construct(
        private Connection $connection,
        private SqsClient $sqs,
        private string $inventoryQueueUrl,
        private string $paymentQueueUrl,
        private string $orderQueueUrl,
    ) {
    }

    public function run(int $batchSize = 100): int
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, event_type, payload, correlation_id FROM outbox WHERE processed = false ORDER BY created_at ASC LIMIT ?',
            [$batchSize]
        );

        $sent = 0;
        foreach ($rows as $row) {
            $this->connection->beginTransaction();
            try {
                $payload = $this->requireString($row, 'payload');
                $command = SagaCommand::fromArray(Json::decodeArray($payload));

                $queueUrl = match ($command->type) {
                    'ReserveInventory', 'ReleaseInventory' => $this->inventoryQueueUrl,
                    'ChargePayment', 'RefundPayment' => $this->paymentQueueUrl,
                    'ConfirmOrder', 'CancelOrder' => $this->orderQueueUrl,
                    default => throw new \RuntimeException("Unknown command type: {$command->type}"),
                };

                $this->sqs->sendMessage([
                    'QueueUrl' => $queueUrl,
                    'MessageBody' => $payload,
                    'MessageAttributes' => [
                        'CorrelationId' => ['DataType' => 'String', 'StringValue' => $command->correlationId->id],
                        'SagaId' => ['DataType' => 'String', 'StringValue' => $command->sagaId],
                    ],
                ]);

                $this->connection->update('outbox', ['processed' => true], ['id' => $this->requireString($row, 'id')], [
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
