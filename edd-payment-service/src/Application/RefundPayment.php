<?php

declare(strict_types=1);

namespace Edd\PaymentService\Application;

/**
 * @phpstan-type RefundPaymentPayload array{orderId: string}
 */
final class RefundPayment
{
    public function __construct(
        public readonly string $orderId,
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
            $correlationId,
        );
    }

    /**
     * @return array{orderId: string, correlationId: string}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'correlationId' => $this->correlationId,
        ];
    }
}
