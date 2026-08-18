<?php

declare(strict_types=1);

namespace Edd\PaymentService\Application;

use Edd\PaymentService\Domain\Amount;

/**
 * @phpstan-type ChargePaymentPayload array{orderId: string, amount: float}
 */
final class ChargePayment
{
    public function __construct(
        public readonly string $orderId,
        public readonly Amount $amount,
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
            new Amount(PaymentPayload::requireFloat($payload, 'amount')),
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
            'amount' => $this->amount->value,
            'correlationId' => $this->correlationId,
        ];
    }
}
