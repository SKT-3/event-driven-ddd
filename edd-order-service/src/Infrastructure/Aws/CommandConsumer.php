<?php

declare(strict_types=1);

namespace Edd\OrderService\Infrastructure\Aws;

use AsyncAws\Sqs\SqsClient;
use Edd\OrderService\Application\CancelOrder;
use Edd\OrderService\Application\CancelOrderHandler;
use Edd\OrderService\Application\ConfirmOrder;
use Edd\OrderService\Application\ConfirmOrderHandler;
use Edd\OrderService\Infrastructure\Idempotency\IdempotencyStoreInterface;
use Edd\OrderService\Infrastructure\Schema\SchemaRegistry;
use Edd\Shared\Json;

final class CommandConsumer
{
    public function __construct(
        private SqsClient $sqs,
        private string $queueUrl,
        private ConfirmOrderHandler $confirmHandler,
        private CancelOrderHandler $cancelHandler,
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

            if ($this->idempotency->isProcessed($messageId, 'order-service-commands')) {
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
                    'ConfirmOrder' => $this->confirmHandler->handle(ConfirmOrder::fromPayload(
                        $command->payload,
                        $command->correlationId,
                    )),
                    'CancelOrder' => $this->cancelHandler->handle(CancelOrder::fromPayload(
                        $command->payload,
                        $command->correlationId,
                    )),
                    default => throw new \RuntimeException("Unknown command type: {$command->type}"),
                };

                $this->idempotency->markProcessed($messageId, 'order-service-commands');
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
