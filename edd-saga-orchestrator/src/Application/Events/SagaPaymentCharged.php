<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application\Events;

/**
 * PaymentCharged as seen by the Saga orchestrator.
 *
 * @phpstan-type PaymentChargedPayload array{orderId: string, amount: float}
 */
final class SagaPaymentCharged
{
    /**
     * @param array<string, mixed> $originalPayload
     */
    public function __construct(
        public readonly string $orderId,
        public readonly float $amount,
        public readonly array $originalPayload,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            SagaPayload::requireString($payload, 'orderId'),
            SagaPayload::requireFloat($payload, 'amount'),
            $payload,
        );
    }

    /**
     * @return array{orderId: string, amount: float}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'amount' => $this->amount,
        ];
    }

    public function eventType(): string
    {
        return 'PaymentCharged';
    }
}
