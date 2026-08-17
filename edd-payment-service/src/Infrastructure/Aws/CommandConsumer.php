<?php
declare(strict_types=1);

namespace Edd\PaymentService\Infrastructure\Aws;

use AsyncAws\Sqs\SqsClient;
use Edd\PaymentService\Application\ChargePayment;
use Edd\PaymentService\Application\ChargePaymentHandler;
use Edd\PaymentService\Application\RefundPayment;
use Edd\PaymentService\Application\RefundPaymentHandler;
use Edd\Shared\IdempotencyStoreInterface;
use Edd\Shared\SagaCommand;

final class CommandConsumer
{
    public function __construct(
        private SqsClient $sqs,
        private string $queueUrl,
        private ChargePaymentHandler $chargeHandler,
        private RefundPaymentHandler $refundHandler,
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

            if ($this->idempotency->isProcessed($messageId, 'payment-service-commands')) {
                $this->delete($message->getReceiptHandle());
                continue;
            }

            try {
                $command = SagaCommand::fromArray(json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR));

                match ($command->type) {
                    'ChargePayment' => $this->chargeHandler->handle(new ChargePayment(
                        $command->payload['orderId'],
                        (float) $command->payload['amount'],
                        $command->correlationId->id,
                    )),
                    'RefundPayment' => $this->refundHandler->handle(new RefundPayment(
                        $command->payload['orderId'],
                        $command->correlationId->id,
                    )),
                    default => throw new \RuntimeException("Unknown command type: {$command->type}"),
                };

                $this->idempotency->markProcessed($messageId, 'payment-service-commands');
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
