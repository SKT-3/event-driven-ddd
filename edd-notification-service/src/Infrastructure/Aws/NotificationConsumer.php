<?php

declare(strict_types=1);

namespace Edd\NotificationService\Infrastructure\Aws;

use AsyncAws\Sqs\SqsClient;
use DateTimeImmutable;
use Edd\NotificationService\Application\NotificationRepository;
use Edd\NotificationService\Domain\Notification;
use Edd\Shared\EventEnvelope;
use Edd\Shared\IdempotencyStoreInterface;
use Edd\Shared\Infrastructure\Database\Transaction;

final class NotificationConsumer
{
    public function __construct(
        private SqsClient $sqs,
        private string $queueUrl,
        private NotificationRepository $notificationRepository,
        private IdempotencyStoreInterface $idempotency,
        private Transaction $transaction,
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
            try {
                $body = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);

                if (!isset($body['Message'])) {
                    throw new \RuntimeException('SNS notification is missing the "Message" field');
                }

                $envelope = EventEnvelope::fromArray(json_decode($body['Message'], true, 512, JSON_THROW_ON_ERROR));
                $messageId = $envelope->messageId->id;

                if ($this->idempotency->isProcessed($messageId, 'notification-service')) {
                    $this->delete($message->getReceiptHandle());
                    continue;
                }

                $this->transaction->begin();
                $this->notificationRepository->add(new Notification(
                    $messageId,
                    $envelope->toArray(),
                    'received',
                    new DateTimeImmutable(),
                ));
                $this->idempotency->markProcessed($messageId, 'notification-service');
                $this->transaction->commit();

                $this->delete($message->getReceiptHandle());
                $count++;
            } catch (\Throwable $e) {
                $this->transaction->rollBack();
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
