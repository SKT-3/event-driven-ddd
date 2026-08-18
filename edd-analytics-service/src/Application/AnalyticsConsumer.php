<?php

declare(strict_types=1);

namespace Edd\AnalyticsService\Application;

use AsyncAws\Sqs\SqsClient;
use Edd\AnalyticsService\Application\Events\AnalyticsEventRecord;
use Edd\AnalyticsService\Domain\AnalyticsEvent;
use Edd\AnalyticsService\Infrastructure\Idempotency\IdempotencyStoreInterface;
use Edd\Shared\EventEnvelope;
use Edd\Shared\Infrastructure\Database\Transaction;
use Edd\Shared\Json;

final class AnalyticsConsumer
{
    private const CONSUMER_NAME = 'analytics-service';

    public function __construct(
        private SqsClient $sqs,
        private string $queueUrl,
        private IdempotencyStoreInterface $idempotency,
        private AnalyticsEventRepository $analyticsEventRepository,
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
                $body = $message->getBody();
                if ($body === null) {
                    throw new \RuntimeException('SQS message body is missing');
                }

                $event = Json::decodeArray($body);
                $source = $this->requireString($event, 'source');
                $detailType = $this->requireString($event, 'detail-type');
                $detail = $this->ensureArray($event, 'detail');

                $envelope = EventEnvelope::fromArray($detail);
                $record = AnalyticsEventRecord::fromEnvelope($envelope, $source, $detailType, $detail);

                if ($this->idempotency->isProcessed($record->messageId, self::CONSUMER_NAME)) {
                    $this->delete($message->getReceiptHandle());
                    continue;
                }

                $this->transaction->begin();
                $transactionActive = true;
                $this->analyticsEventRepository->add(new AnalyticsEvent(
                    $record->messageId,
                    $record->source,
                    $record->detailType,
                    $record->payload,
                    $record->recordedAt,
                ));
                $this->idempotency->markProcessed($record->messageId, self::CONSUMER_NAME);
                $this->transaction->commit();

                $this->delete($message->getReceiptHandle());
                $count++;
            } catch (\Throwable $e) {
                if ($transactionActive) {
                    $this->transaction->rollBack();
                }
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

    /**
     * @param array<string, mixed> $data
     */
    private function requireString(array $data, string $key): string
    {
        if (!\array_key_exists($key, $data) || !\is_string($data[$key])) {
            throw new \RuntimeException("Expected string for key '$key'");
        }

        return $data[$key];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function ensureArray(array $data, string $key): array
    {
        if (!\array_key_exists($key, $data)) {
            throw new \RuntimeException("Expected array for key '$key'");
        }

        $value = $data[$key];

        if (\is_string($value)) {
            return Json::decodeArray($value);
        }

        if (\is_array($value)) {
            $result = [];
            foreach ($value as $k => $v) {
                if (!\is_string($k)) {
                    throw new \RuntimeException("Expected '$key' keys to be strings");
                }
                $result[$k] = $v;
            }

            return $result;
        }

        throw new \RuntimeException("Expected array or JSON string for key '$key'");
    }
}
