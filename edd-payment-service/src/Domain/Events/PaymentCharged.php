<?php

declare(strict_types=1);

namespace Edd\PaymentService\Domain\Events;

use Edd\PaymentService\Domain\Amount;
use Edd\Shared\DomainEventInterface;

/**
 * @phpstan-type PaymentChargedPayload array{orderId: string, amount: float}
 */
final class PaymentCharged implements DomainEventInterface
{
    public function __construct(
        public readonly string $orderId,
        public readonly Amount $amount,
    ) {
    }

    public function eventType(): string
    {
        return 'PaymentCharged';
    }

    /**
     * @return array{orderId: string, amount: float}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'amount' => $this->amount->value,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload): self
    {
        return new self(
            PaymentEventPayload::requireString($payload, 'orderId'),
            new Amount(PaymentEventPayload::requireFloat($payload, 'amount')),
        );
    }
}
