<?php
declare(strict_types=1);

namespace Edd\InventoryService\Domain;

use Edd\InventoryService\Domain\Events\InventoryReleased;
use Edd\InventoryService\Domain\Events\InventoryReserved;
use Edd\InventoryService\Domain\Events\InventoryReservationFailed;

final class Reservation
{
    /** @var array<object> */
    private array $events = [];

    public function __construct(
        public ReservationId $id,
        public string $orderId,
        public string $productId,
        public int $quantity,
        public InventoryStatus $status,
    ) {
    }

    public static function reserve(ReservationId $id, string $orderId, string $productId, int $quantity): self
    {
        $reservation = new self($id, $orderId, $productId, $quantity, InventoryStatus::RESERVED);
        $reservation->record(new InventoryReserved($orderId, $productId, $quantity, $id->id));

        return $reservation;
    }

    public static function fail(ReservationId $id, string $orderId, string $productId, int $quantity, string $reason): self
    {
        $reservation = new self($id, $orderId, $productId, $quantity, InventoryStatus::FAILED);
        $reservation->record(new InventoryReservationFailed($orderId, $productId, $quantity, $reason));

        return $reservation;
    }

    public function release(): void
    {
        $this->status = InventoryStatus::RELEASED;
        $this->record(new InventoryReleased($this->orderId, $this->productId, $this->quantity, $this->id->id));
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
