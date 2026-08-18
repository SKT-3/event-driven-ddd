<?php

declare(strict_types=1);

namespace Edd\PaymentService\Application;

/**
 * @phpstan-type ChargePaymentPayload array{orderId: string, amount: float}
 */
final class ChargePayment
{
    public function __construct(
        public readonly string $orderId,
        public readonly float $amount,
        public readonly string $correlationId,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload, string $correlationId): self
    {
        return new self(
            PaymentPayload::requireString($payload, 'orderId'),
            PaymentPayload::requireFloat($payload, 'amount'),
            $correlationId,
        );
    }

    /**
     * @return array{orderId: string, amount: float, correlationId: string}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'amount' => $this->amount,
            'correlationId' => $this->correlationId,
        ];
    }
}
