<?php

declare(strict_types=1);

namespace Edd\OrderService\Application;

use Edd\OrderService\Domain\OrderId;

/**
 * @phpstan-type ConfirmOrderPayload array{orderId: string}
 */
final class ConfirmOrder
{
    public function __construct(
        public readonly OrderId $orderId,
        public readonly string $correlationId,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload, string $correlationId): self
    {
        return new self(
            new OrderId(OrderPayload::requireString($payload, 'orderId')),
            $correlationId,
        );
    }

    /**
     * @return array{orderId: string, correlationId: string}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId->id,
            'correlationId' => $this->correlationId,
        ];
    }
}
