<?php

declare(strict_types=1);

namespace Edd\OrderService\Application;

/**
 * @phpstan-type ConfirmOrderPayload array{orderId: string}
 */
final class ConfirmOrder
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
            OrderPayload::requireString($payload, 'orderId'),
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
