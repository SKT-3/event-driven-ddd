<?php
declare(strict_types=1);

namespace Edd\PaymentService\Domain;

use Edd\PaymentService\Domain\Events\PaymentCharged;
use Edd\PaymentService\Domain\Events\PaymentFailed;
use Edd\PaymentService\Domain\Events\PaymentRefunded;

final class Payment
{
    /** @var array<object> */
    private array $events = [];

    public function __construct(
        public PaymentId $id,
        public string $orderId,
        public float $amount,
        public PaymentStatus $status,
    ) {
    }

    public static function charge(PaymentId $id, string $orderId, float $amount): self
    {
        $payment = new self($id, $orderId, $amount, PaymentStatus::CHARGED);
        $payment->record(new PaymentCharged($orderId, $amount));

        return $payment;
    }

    public static function fail(PaymentId $id, string $orderId, string $reason): self
    {
        $payment = new self($id, $orderId, 0.0, PaymentStatus::FAILED);
        $payment->record(new PaymentFailed($orderId, $reason));

        return $payment;
    }

    public function refund(): void
    {
        $this->status = PaymentStatus::REFUNDED;
        $this->record(new PaymentRefunded($this->orderId));
    }

    public function releaseEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }

    public function record(object $event): void
    {
        $this->events[] = $event;
    }
}
