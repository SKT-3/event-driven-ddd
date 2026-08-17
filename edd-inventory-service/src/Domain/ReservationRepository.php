<?php

declare(strict_types=1);

namespace Edd\InventoryService\Domain;

interface ReservationRepository
{
    public function save(Reservation $reservation): void;

    public function findByOrderId(string $orderId): ?Reservation;
}
