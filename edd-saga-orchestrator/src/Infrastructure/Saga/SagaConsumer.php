<?php
declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Saga;

use AsyncAws\Sqs\SqsClient;
use Edd\Shared\CorrelationId;
use Edd\Shared\EventEnvelope;
use Edd\Shared\IdempotencyStoreInterface;
use Edd\SagaOrchestrator\Application\SagaOrchestrator;

final class SagaConsumer
{
    public function __construct(
        private SqsClient $sqs,
        private string $commandsQueueUrl,
        private string $repliesQueueUrl,
        private SagaOrchestrator $orchestrator,
        private IdempotencyStoreInterface $idempotency,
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
                $envelope = EventEnvelope::fromArray(json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR));
                $messageId = $envelope->messageId->id;
                $correlationId = $envelope->correlationId;
                $payload = json_decode($envelope->payload, true, 512, JSON_THROW_ON_ERROR);

                if ($this->idempotency->isProcessed($messageId, 'saga-orchestrator')) {
                    $this->delete($queueUrl, $message->getReceiptHandle());
                    continue;
                }

                match ($envelope->eventType) {
                    'OrderPlaced' => $this->orchestrator->onOrderPlaced($payload, $correlationId),
                    'InventoryReserved' => $this->orchestrator->onInventoryReserved($payload['orderId'], $correlationId),
                    'InventoryReservationFailed' => $this->orchestrator->onInventoryReservationFailed($payload['orderId'], $correlationId),
                    'PaymentCharged' => $this->orchestrator->onPaymentCharged($payload['orderId'], $correlationId),
                    'PaymentFailed' => $this->orchestrator->onPaymentFailed($payload['orderId'], $correlationId),
                    'InventoryReleased' => $this->orchestrator->onInventoryReleased($payload['orderId'], $correlationId),
                    'OrderConfirmed' => $this->orchestrator->onOrderConfirmed($payload['orderId']),
                    'OrderCancelled' => $this->orchestrator->onOrderCancelled($payload['orderId']),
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

    private function delete(string $queueUrl, string $receiptHandle): void
    {
        $this->sqs->deleteMessage([
            'QueueUrl' => $queueUrl,
            'ReceiptHandle' => $receiptHandle,
        ]);
    }
}
