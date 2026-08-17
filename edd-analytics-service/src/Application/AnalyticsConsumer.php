<?php
declare(strict_types=1);

namespace Edd\AnalyticsService\Application;

use AsyncAws\Sqs\SqsClient;
use Doctrine\DBAL\Connection;
use Edd\Shared\EventEnvelope;
use Edd\Shared\IdempotencyStoreInterface;

final class AnalyticsConsumer
{
    private const CONSUMER_NAME = 'analytics-service';

    public function __construct(
        private SqsClient $sqs,
        private string $queueUrl,
        private IdempotencyStoreInterface $idempotency,
        private Connection $connection,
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
                $event = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);

                $source = $event['source'] ?? 'unknown';
                $detailType = $event['detail-type'] ?? 'unknown';
                $detail = $event['detail'] ?? [];

                $envelope = EventEnvelope::fromArray($detail);
                $messageId = $envelope->messageId->id;

                if ($this->idempotency->isProcessed($messageId, self::CONSUMER_NAME)) {
                    $this->delete($message->getReceiptHandle());
                    continue;
                }

                $this->connection->insert('analytics_events', [
                    'id' => $messageId,
                    'source' => $source,
                    'detail_type' => $detailType,
                    'payload' => json_encode($detail, JSON_THROW_ON_ERROR),
                    'created_at' => (new \DateTimeImmutable())->format('c'),
                ]);

                $this->idempotency->markProcessed($messageId, self::CONSUMER_NAME);
                $this->delete($message->getReceiptHandle());
                $count++;
            } catch (\Throwable $e) {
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
