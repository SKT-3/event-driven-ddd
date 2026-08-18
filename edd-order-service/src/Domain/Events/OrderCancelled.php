<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain\Events;

use Edd\OrderService\Domain\OrderId;
use Edd\Shared\DomainEventInterface;

/**
 * @phpstan-type OrderCancelledPayload array{orderId: string, reason: string}
 */
final class OrderCancelled implements DomainEventInterface
{
    public function __construct(
        public readonly OrderId $orderId,
        public readonly string $reason,
    ) {
    }

    public function eventType(): string
    {
        return 'OrderCancelled';
    }

    /**
     * @return array{orderId: string, reason: string}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId->id,
            'reason' => $this->reason,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            new OrderId(OrderEventPayload::requireString($payload, 'orderId')),
            OrderEventPayload::requireString($payload, 'reason'),
        );
    }
}
