<?php

declare(strict_types=1);

namespace Edd\NotificationService\Infrastructure\Aws;

use AsyncAws\Sqs\SqsClient;
use Edd\NotificationService\Application\NotificationRecord;
use Edd\NotificationService\Application\NotificationRepository;
use Edd\NotificationService\Domain\Notification;
use Edd\NotificationService\Infrastructure\Idempotency\IdempotencyStoreInterface;
use Edd\Shared\EventEnvelope;
use Edd\Shared\Infrastructure\Database\Transaction;
use Edd\Shared\Json;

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
            $transactionActive = false;
            try {
                $body = Json::decodeArray($message->getBody() ?? '');

                if (!\array_key_exists('Message', $body) || !\is_string($body['Message'])) {
                    throw new \RuntimeException('SNS notification is missing the "Message" field');
                }

                $envelope = EventEnvelope::fromArray(Json::decodeArray($body['Message']));
                $record = NotificationRecord::fromEnvelope($envelope);

                if ($this->idempotency->isProcessed($record->messageId, 'notification-service')) {
                    $this->delete($message->getReceiptHandle());
                    continue;
                }

                $this->transaction->begin();
                $transactionActive = true;
                $this->notificationRepository->add(new Notification(
                    $record->messageId,
                    $record->content,
                    'received',
                    $record->receivedAt,
                ));
                $this->idempotency->markProcessed($record->messageId, 'notification-service');
                $this->transaction->commit();

                $this->delete($message->getReceiptHandle());
                $count++;
            } catch (\Throwable $e) {
                if ($transactionActive) {
                    $this->transaction->rollBack();
                }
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
