<?php
declare(strict_types=1);

namespace Edd\InventoryService\Infrastructure\Aws;

use AsyncAws\Sqs\SqsClient;
use Edd\InventoryService\Application\ReleaseInventory;
use Edd\InventoryService\Application\ReleaseInventoryHandler;
use Edd\InventoryService\Application\ReserveInventory;
use Edd\InventoryService\Application\ReserveInventoryHandler;
use Edd\Shared\IdempotencyStoreInterface;
use Edd\Shared\SagaCommand;

final class CommandConsumer
{
    public function __construct(
        private SqsClient $sqs,
        private string $queueUrl,
        private ReserveInventoryHandler $reserveHandler,
        private ReleaseInventoryHandler $releaseHandler,
        private IdempotencyStoreInterface $idempotency,
    ) {
    }

    public function runOnce(): int
    {
        $response = $this->sqs->receiveMessage([
            'QueueUrl' => $this->queueUrl,
            'MaxNumberOfMessages' => 1,
            'VisibilityTimeout' => 30,
            'WaitTimeSeconds' => 5,
            'AttributeNames' => ['All'],
        ]);

        $count = 0;
        foreach ($response->getMessages() as $message) {
            $messageId = $message->getMessageId();

            if ($this->idempotency->isProcessed($messageId, 'inventory-service-commands')) {
                $this->delete($message->getReceiptHandle());
                continue;
            }

            try {
                $command = SagaCommand::fromArray(json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR));

                match ($command->type) {
                    'ReserveInventory' => $this->reserveHandler->handle(new ReserveInventory(
                        $command->payload['orderId'],
                        $command->payload['productId'],
                        (int) $command->payload['quantity'],
                        $command->correlationId->id,
                    )),
                    'ReleaseInventory' => $this->releaseHandler->handle(new ReleaseInventory(
                        $command->payload['orderId'],
                        $command->correlationId->id,
                    )),
                    default => throw new \RuntimeException("Unknown command type: {$command->type}"),
                };

                $this->idempotency->markProcessed($messageId, 'inventory-service-commands');
                $this->delete($message->getReceiptHandle());
                $count++;
            } catch (\Throwable $e) {
                // Do not delete; SQS will make the message visible again after visibility timeout.
                throw $e;
            }
        }

        return $count;
    }

    private function delete(string $receiptHandle): void
    {
        $this->sqs->deleteMessage([
            'QueueUrl' => $this->queueUrl,
            'ReceiptHandle' => $receiptHandle,
        ]);
    }
}
