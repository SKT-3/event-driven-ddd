<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain\Events;

use Edd\Shared\DomainEventInterface;

/**
 * @phpstan-type OrderConfirmedPayload array{orderId: string}
 */
final class OrderConfirmed implements DomainEventInterface
{
    public function __construct(
        public readonly string $orderId,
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
        return ['orderId' => $this->orderId];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(OrderEventPayload::requireString($payload, 'orderId'));
    }
}
