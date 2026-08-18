<?php

declare(strict_types=1);

namespace Edd\PaymentService\Domain\Events;

use Edd\Shared\DomainEventInterface;

/**
 * @phpstan-type PaymentRefundedPayload array{orderId: string}
 */
final class PaymentRefunded implements DomainEventInterface
{
    public function __construct(
        public readonly string $orderId,
    ) {
    }

    public function eventType(): string
    {
        return 'PaymentRefunded';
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
        return new self(PaymentEventPayload::requireString($payload, 'orderId'));
    }
}
