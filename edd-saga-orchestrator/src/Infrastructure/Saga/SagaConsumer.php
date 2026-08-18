<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Saga;

use AsyncAws\Sqs\SqsClient;
use Edd\SagaOrchestrator\Application\Events\SagaInventoryReleased;
use Edd\SagaOrchestrator\Application\Events\SagaInventoryReservationFailed;
use Edd\SagaOrchestrator\Application\Events\SagaInventoryReserved;
use Edd\SagaOrchestrator\Application\Events\SagaOrderCancelled;
use Edd\SagaOrchestrator\Application\Events\SagaOrderConfirmed;
use Edd\SagaOrchestrator\Application\Events\SagaOrderPlaced;
use Edd\SagaOrchestrator\Application\Events\SagaPaymentCharged;
use Edd\SagaOrchestrator\Application\Events\SagaPaymentFailed;
use Edd\SagaOrchestrator\Application\SagaOrchestrator;
use Edd\SagaOrchestrator\Infrastructure\Idempotency\IdempotencyStoreInterface;
use Edd\SagaOrchestrator\Infrastructure\Schema\SchemaRegistry;
use Edd\Shared\CorrelationId;
use Edd\Shared\EventEnvelope;
use Edd\Shared\Json;

final class SagaConsumer
{
    public function __construct(
        private SqsClient $sqs,
        private string $commandsQueueUrl,
        private string $repliesQueueUrl,
        private SagaOrchestrator $orchestrator,
        private IdempotencyStoreInterface $idempotency,
        private SchemaRegistry $schemaRegistry,
    ) {
    }

    public function runOnce(): int
    {
        $processed = 0;

        $processed += $this->pollQueue($this->commandsQueueUrl);
        $processed += $this->pollQueue($this->repliesQueueUrl);

        return $processed;
    }

    private function pollQueue(string $queueUrl): int
    {
        $response = $this->sqs->receiveMessage([
            'QueueUrl' => $queueUrl,
            'MaxNumberOfMessages' => 1,
            'VisibilityTimeout' => 30,
            'WaitTimeSeconds' => 2,
            'AttributeNames' => ['All'],
        ]);

        $count = 0;
        foreach ($response->getMessages() as $message) {
            try {
                $body = $message->getBody();
                if ($body === null) {
                    throw new \RuntimeException('SQS message body is missing');
                }

                $envelope = EventEnvelope::fromArray(Json::decodeArray($body));
                $messageId = $envelope->messageId->id;
                $correlationId = $envelope->correlationId;
                $payload = Json::decodeArray($envelope->payload);

                if ($this->idempotency->isProcessed($messageId, 'saga-orchestrator')) {
                    $this->delete($queueUrl, $message->getReceiptHandle());
                    continue;
                }

                $this->schemaRegistry->requireValidation($payload, $envelope->eventType, $envelope->version);

                match ($envelope->eventType) {
                    'OrderPlaced' => $this->orchestrator->onOrderPlaced(
                        SagaOrderPlaced::fromPayload($payload),
                        $correlationId,
                    ),
                    'InventoryReserved' => $this->orchestrator->onInventoryReserved(
                        SagaInventoryReserved::fromPayload($payload),
                        $correlationId,
                    ),
                    'InventoryReservationFailed' => $this->orchestrator->onInventoryReservationFailed(
                        SagaInventoryReservationFailed::fromPayload($payload),
                        $correlationId,
                    ),
                    'PaymentCharged' => $this->orchestrator->onPaymentCharged(
                        SagaPaymentCharged::fromPayload($payload),
                        $correlationId,
                    ),
                    'PaymentFailed' => $this->orchestrator->onPaymentFailed(
                        SagaPaymentFailed::fromPayload($payload),
                        $correlationId,
                    ),
                    'InventoryReleased' => $this->orchestrator->onInventoryReleased(
                        SagaInventoryReleased::fromPayload($payload),
                        $correlationId,
                    ),
                    'OrderConfirmed' => $this->orchestrator->onOrderConfirmed(
                        SagaOrderConfirmed::fromPayload($payload),
                    ),
                    'OrderCancelled' => $this->orchestrator->onOrderCancelled(
                        SagaOrderCancelled::fromPayload($payload),
                    ),
                    default => throw new \RuntimeException("Unknown event: {$envelope->eventType}"),
                };

                $this->idempotency->markProcessed($messageId, 'saga-orchestrator');
                $this->delete($queueUrl, $message->getReceiptHandle());
                $count++;
            } catch (\Throwable $e) {
                throw $e;
            }
        }

        return $count;
    }

    private function delete(string $queueUrl, ?string $receiptHandle): void
    {
        if ($receiptHandle === null) {
            throw new \RuntimeException('Missing receipt handle');
        }

        $this->sqs->deleteMessage([
            'QueueUrl' => $queueUrl,
            'ReceiptHandle' => $receiptHandle,
        ]);
    }
}
