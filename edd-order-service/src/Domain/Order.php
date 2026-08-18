<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain;

use Doctrine\ORM\Mapping as ORM;
use Edd\OrderService\Domain\Events\OrderCancelled;
use Edd\OrderService\Domain\Events\OrderConfirmed;
use Edd\OrderService\Domain\Events\OrderPlaced;
use Edd\OrderService\Domain\Exception\InvalidStatusTransitionException;
use Edd\Shared\DomainEventInterface;

#[ORM\Entity]
#[ORM\Table(name: 'orders')]
final class Order
{
    /** @var list<DomainEventInterface> */
    private array $events = [];

    #[ORM\Id]
    #[ORM\Column(type: 'string')]
    public string $id;

    #[ORM\Column(type: 'string', name: 'customer_id')]
    public string $customerId;

    #[ORM\Column(type: 'string', name: 'product_id')]
    public string $productId;

    #[ORM\Column(type: 'integer')]
    public int $quantity;

    #[ORM\Column(type: 'float', name: 'amount')]
    public float $amount;

    #[ORM\Column(enumType: OrderStatus::class, name: 'status')]
    public OrderStatus $status;

    public function __construct(
        OrderId $id,
        string $customerId,
        string $productId,
        int $quantity,
        float $amount,
        OrderStatus $status,
    ) {
        $this->id = $id->id;
        $this->customerId = $customerId;
        $this->productId = $productId;
        $this->quantity = $quantity;
        $this->amount = $amount;
        $this->status = $status;
    }

    public static function place(OrderId $id, string $customerId, string $productId, int $quantity, float $amount): self
    {
        $order = new self($id, $customerId, $productId, $quantity, $amount, OrderStatus::PENDING);
        $order->record(new OrderPlaced($id->id, $customerId, $productId, $quantity, $amount));

        return $order;
    }

    public function confirm(): void
    {
        if ($this->status !== OrderStatus::PENDING) {
            throw InvalidStatusTransitionException::fromTo($this->status->value, OrderStatus::CONFIRMED->value);
        }

        $this->status = OrderStatus::CONFIRMED;
        $this->record(new OrderConfirmed($this->id));
    }

    public function cancel(string $reason): void
    {
        if ($this->status === OrderStatus::CANCELLED) {
            throw InvalidStatusTransitionException::fromTo($this->status->value, OrderStatus::CANCELLED->value);
        }

        $this->status = OrderStatus::CANCELLED;
        $this->record(new OrderCancelled($this->id, $reason));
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

    public function record(DomainEventInterface $event): void
    {
        $this->events[] = $event;
    }
}
