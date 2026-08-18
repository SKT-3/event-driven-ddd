<?php

declare(strict_types=1);

namespace Edd\OrderService\Application;

/**
 * @phpstan-type CancelOrderPayload array{orderId: string, reason: string}
 */
final class CancelOrder
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $reason,
        public readonly string $correlationId,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload, string $correlationId): self
    {
        return new self(
            OrderPayload::requireString($payload, 'orderId'),
            OrderPayload::requireString($payload, 'reason'),
            $correlationId,
        );
    }

    /**
     * @return array{orderId: string, reason: string, correlationId: string}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'reason' => $this->reason,
            'correlationId' => $this->correlationId,
        ];
    }
}
