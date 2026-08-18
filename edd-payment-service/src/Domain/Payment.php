<?php

declare(strict_types=1);

namespace Edd\PaymentService\Domain;

use Doctrine\ORM\Mapping as ORM;
use Edd\PaymentService\Domain\Amount;
use Edd\PaymentService\Domain\Events\PaymentCharged;
use Edd\PaymentService\Domain\Events\PaymentFailed;
use Edd\PaymentService\Domain\Events\PaymentRefunded;
use Edd\Shared\DomainEventInterface;

#[ORM\Entity]
#[ORM\Table(name: 'payments')]
final class Payment
{
    /** @var list<DomainEventInterface> */
    private array $events = [];

    #[ORM\Id]
    #[ORM\Column(type: 'string')]
    public string $id;

    #[ORM\Column(type: 'string', name: 'order_id')]
    public string $orderId;

    #[ORM\Column(type: 'float')]
    public float $amount;

    #[ORM\Column(enumType: PaymentStatus::class)]
    public PaymentStatus $status;

    public function __construct(
        PaymentId $id,
        string $orderId,
        Amount $amount,
        PaymentStatus $status,
    ) {
        $this->id = $id->id;
        $this->orderId = $orderId;
        $this->amount = $amount->value;
        $this->status = $status;
    }

    public static function charge(PaymentId $id, string $orderId, Amount $amount): self
    {
        if ($amount->value >= 1000.0 || \str_starts_with($orderId, 'FAIL')) {
            $reason = $amount->value >= 1000.0
                ? 'Payment amount exceeds limit'
                : 'Order flagged for failure';

            $payment = new self($id, $orderId, $amount, PaymentStatus::FAILED);
            $payment->record(new PaymentFailed($orderId, $reason));

            return $payment;
        }

        $payment = new self($id, $orderId, $amount, PaymentStatus::CHARGED);
        $payment->record(new PaymentCharged($orderId, $amount));

        return $payment;
    }

    public function refund(): void
    {
        $this->status = PaymentStatus::REFUNDED;
        $this->record(new PaymentRefunded($this->orderId));
    }

    /**
     * @return list<DomainEventInterface>
     */
    public function releaseEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }

    public function amount(): Amount
    {
        return new Amount($this->amount);
    }

    public function record(DomainEventInterface $event): void
    {
        $this->events[] = $event;
    }
}
