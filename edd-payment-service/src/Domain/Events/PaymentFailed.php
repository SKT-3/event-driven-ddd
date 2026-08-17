<?php
declare(strict_types=1);

namespace Edd\PaymentService\Domain\Events;

use Edd\Shared\DomainEventInterface;

final class PaymentFailed implements DomainEventInterface
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $reason,
    ) {
    }

    public function eventType(): string
    {
        return 'PaymentFailed';
    }

    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'reason' => $this->reason,
        ];
    }

    public static function fromPayload(array $payload): self
    {
        return new self(
            $payload['orderId'],
            $payload['reason'],
        );
    }
}
