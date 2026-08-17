<?php
declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Saga;

use AsyncAws\Sqs\SqsClient;
use Doctrine\DBAL\Connection;
use Edd\Shared\SagaCommand;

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
                $command = SagaCommand::fromArray(json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR));

                $queueUrl = match ($command->type) {
                    'ReserveInventory', 'ReleaseInventory' => $this->inventoryQueueUrl,
                    'ChargePayment', 'RefundPayment' => $this->paymentQueueUrl,
                    'ConfirmOrder', 'CancelOrder' => $this->orderQueueUrl,
                    default => throw new \RuntimeException("Unknown command type: {$command->type}"),
                };

                $this->sqs->sendMessage([
                    'QueueUrl' => $queueUrl,
                    'MessageBody' => $row['payload'],
                    'MessageAttributes' => [
                        'CorrelationId' => ['DataType' => 'String', 'StringValue' => $command->correlationId->id],
                        'SagaId' => ['DataType' => 'String', 'StringValue' => $command->sagaId],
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
