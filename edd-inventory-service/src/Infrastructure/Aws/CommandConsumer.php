<?php

declare(strict_types=1);

namespace Edd\InventoryService\Infrastructure\Aws;

use AsyncAws\Sqs\SqsClient;
use Edd\InventoryService\Application\ReleaseInventory;
use Edd\InventoryService\Application\ReleaseInventoryHandler;
use Edd\InventoryService\Application\ReserveInventory;
use Edd\InventoryService\Application\ReserveInventoryHandler;
use Edd\InventoryService\Infrastructure\Idempotency\IdempotencyStoreInterface;
use Edd\InventoryService\Infrastructure\Schema\SchemaRegistry;
use Edd\Shared\Json;

final class CommandConsumer
{
    public function __construct(
        private SqsClient $sqs,
        private string $queueUrl,
        private ReserveInventoryHandler $reserveHandler,
        private ReleaseInventoryHandler $releaseHandler,
        private IdempotencyStoreInterface $idempotency,
        private SchemaRegistry $schemaRegistry,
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
            if ($messageId === null) {
                continue;
            }

            if ($this->idempotency->isProcessed($messageId, 'inventory-service-commands')) {
                $this->delete($message->getReceiptHandle());
                continue;
            }

            try {
                $body = $message->getBody();
                if ($body === null) {
                    throw new \RuntimeException('SQS message body is missing');
                }

                $command = IncomingCommand::fromArray(Json::decodeArray($body));

                $this->schemaRegistry->requireValidation($command->payload, $command->type, '1.0');

                match ($command->type) {
                    'ReserveInventory' => $this->reserveHandler->handle(ReserveInventory::fromPayload(
                        $command->payload,
                        $command->correlationId,
                    )),
                    'ReleaseInventory' => $this->releaseHandler->handle(ReleaseInventory::fromPayload(
                        $command->payload,
                        $command->correlationId,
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

    private function delete(?string $receiptHandle): void
    {
        if ($receiptHandle === null) {
            throw new \RuntimeException('Missing receipt handle');
        }

        $this->sqs->deleteMessage([
            'QueueUrl' => $this->queueUrl,
            'ReceiptHandle' => $receiptHandle,
        ]);
    }
}
