<?php
declare(strict_types=1);

namespace Edd\PaymentService\Domain\Events;

use Edd\Shared\DomainEventInterface;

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

    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
        ];
    }

    public static function fromPayload(array $payload): self
    {
        return new self(
            $payload['orderId'],
        );
    }
}
