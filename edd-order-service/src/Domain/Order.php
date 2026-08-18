<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain;

use Doctrine\ORM\Mapping as ORM;
use Edd\OrderService\Domain\Amount;
use Edd\OrderService\Domain\CustomerId;
use Edd\OrderService\Domain\Events\OrderCancelled;
use Edd\OrderService\Domain\Events\OrderConfirmed;
use Edd\OrderService\Domain\Events\OrderPlaced;
use Edd\OrderService\Domain\Exception\InvalidStatusTransitionException;
use Edd\OrderService\Domain\ProductId;
use Edd\OrderService\Domain\Quantity;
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
        CustomerId $customerId,
        ProductId $productId,
        Quantity $quantity,
        Amount $amount,
        OrderStatus $status,
    ) {
        $this->id = $id->id;
        $this->customerId = $customerId->id;
        $this->productId = $productId->id;
        $this->quantity = $quantity->value;
        $this->amount = $amount->value;
        $this->status = $status;
    }

    public static function place(OrderId $id, CustomerId $customerId, ProductId $productId, Quantity $quantity, Amount $amount): self
    {
        $order = new self($id, $customerId, $productId, $quantity, $amount, OrderStatus::PENDING);
        $order->record(new OrderPlaced($id, $customerId, $productId, $quantity, $amount));

        return $order;
    }

    public function confirm(): void
    {
        if ($this->status !== OrderStatus::PENDING) {
            throw InvalidStatusTransitionException::fromTo($this->status->value, OrderStatus::CONFIRMED->value);
        }

        $this->status = OrderStatus::CONFIRMED;
        $this->record(new OrderConfirmed(new OrderId($this->id)));
    }

    public function cancel(string $reason): void
    {
        if ($this->status === OrderStatus::CANCELLED) {
            throw InvalidStatusTransitionException::fromTo($this->status->value, OrderStatus::CANCELLED->value);
        }

        $this->status = OrderStatus::CANCELLED;
        $this->record(new OrderCancelled(new OrderId($this->id), $reason));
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

    public function customerId(): CustomerId
    {
        return new CustomerId($this->customerId);
    }

    public function productId(): ProductId
    {
        return new ProductId($this->productId);
    }

    public function quantity(): Quantity
    {
        return new Quantity($this->quantity);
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
