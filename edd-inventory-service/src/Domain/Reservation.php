<?php

declare(strict_types=1);

namespace Edd\InventoryService\Domain;

use Doctrine\ORM\Mapping as ORM;
use Edd\InventoryService\Domain\Events\InventoryReleased;
use Edd\InventoryService\Domain\Events\InventoryReservationFailed;
use Edd\InventoryService\Domain\Events\InventoryReserved;
use Edd\InventoryService\Domain\ProductId;
use Edd\InventoryService\Domain\Quantity;
use Edd\Shared\DomainEventInterface;

#[ORM\Entity]
#[ORM\Table(name: 'reservations')]
final class Reservation
{
    /** @var list<DomainEventInterface> */
    private array $events = [];

    #[ORM\Id]
    #[ORM\Column(type: 'string')]
    public string $id;

    #[ORM\Column(type: 'string', name: 'order_id')]
    public string $orderId;

    #[ORM\Column(type: 'string', name: 'product_id')]
    public string $productId;

    #[ORM\Column(type: 'integer')]
    public int $quantity;

    #[ORM\Column(enumType: InventoryStatus::class)]
    public InventoryStatus $status;

    public function __construct(
        ReservationId $id,
        string $orderId,
        ProductId $productId,
        Quantity $quantity,
        InventoryStatus $status,
    ) {
        $this->id = $id->id;
        $this->orderId = $orderId;
        $this->productId = $productId->id;
        $this->quantity = $quantity->value;
        $this->status = $status;
    }

    public static function reserve(ReservationId $id, string $orderId, ProductId $productId, Quantity $quantity): self
    {
        if ($productId->id === 'FAIL' || $quantity->value > 100) {
            $reason = $productId->id === 'FAIL'
                ? 'Product flagged as failure'
                : 'Quantity exceeds 100';

            $reservation = new self($id, $orderId, $productId, $quantity, InventoryStatus::FAILED);
            $reservation->record(new InventoryReservationFailed($orderId, $productId, $quantity, $reason));

            return $reservation;
        }

        $reservation = new self($id, $orderId, $productId, $quantity, InventoryStatus::RESERVED);
        $reservation->record(new InventoryReserved($orderId, $productId, $quantity, $id->id));

        return $reservation;
    }

    public function release(): void
    {
        $this->status = InventoryStatus::RELEASED;
        $this->record(new InventoryReleased($this->orderId, $this->productId(), $this->quantity(), $this->id));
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

    public function productId(): ProductId
    {
        return new ProductId($this->productId);
    }

    public function quantity(): Quantity
    {
        return new Quantity($this->quantity);
    }

    public function record(DomainEventInterface $event): void
    {
        $this->events[] = $event;
    }
}
