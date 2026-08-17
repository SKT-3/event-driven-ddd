<?php
declare(strict_types=1);

namespace Edd\OrderService\Domain;

use Edd\OrderService\Domain\Events\OrderCancelled;
use Edd\OrderService\Domain\Events\OrderConfirmed;
use Edd\OrderService\Domain\Events\OrderPlaced;
use Edd\OrderService\Domain\Exception\InvalidStatusTransitionException;

final class Order
{
    /** @var array<object> */
    private array $events = [];

    public function __construct(
        public OrderId $id,
        public string $customerId,
        public string $productId,
        public int $quantity,
        public float $amount,
        public OrderStatus $status,
    ) {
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
        $this->record(new OrderConfirmed($this->id->id));
    }

    public function cancel(string $reason): void
    {
        if ($this->status === OrderStatus::CANCELLED) {
            throw InvalidStatusTransitionException::fromTo($this->status->value, OrderStatus::CANCELLED->value);
        }

        $this->status = OrderStatus::CANCELLED;
        $this->record(new OrderCancelled($this->id->id, $reason));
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
