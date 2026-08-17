<?php
declare(strict_types=1);

namespace Edd\PaymentService\Domain\Events;

use Edd\Shared\DomainEventInterface;

final class PaymentCharged implements DomainEventInterface
{
    public function __construct(
        public readonly string $orderId,
        public readonly float $amount,
    ) {
    }

    public function eventType(): string
    {
        return 'PaymentCharged';
    }

    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'amount' => $this->amount,
        ];
    }

    public static function fromPayload(array $payload): self
    {
        return new self(
            $payload['orderId'],
            $payload['amount'],
        );
    }
}
