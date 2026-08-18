<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain\Events;

use Edd\OrderService\Domain\OrderId;
use Edd\Shared\DomainEventInterface;

/**
 * @phpstan-type OrderConfirmedPayload array{orderId: string}
 */
final class OrderConfirmed implements DomainEventInterface
{
    public function __construct(
        public readonly OrderId $orderId,
    ) {
    }

    public function eventType(): string
    {
        return 'OrderConfirmed';
    }

    /**
     * @return array{orderId: string}
     */
    public function toPayload(): array
    {
        return ['orderId' => $this->orderId->id];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(new OrderId(OrderEventPayload::requireString($payload, 'orderId')));
    }
}
