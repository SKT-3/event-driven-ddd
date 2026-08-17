<?php
declare(strict_types=1);

namespace Edd\OrderService\Domain\Events;

use Edd\Shared\DomainEventInterface;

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

    public function toPayload(): array
    {
        return ['orderId' => $this->orderId];
    }

    public static function fromPayload(array $payload): self
    {
        return new self($payload['orderId']);
    }
}
