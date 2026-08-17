<?php

declare(strict_types=1);

namespace Edd\InventoryService\Infrastructure\Database;

use Doctrine\DBAL\Connection;
use Edd\InventoryService\Domain\InventoryStatus;
use Edd\InventoryService\Domain\Reservation;
use Edd\InventoryService\Domain\ReservationId;
use Edd\InventoryService\Domain\ReservationRepository;

final class DbalReservationRepository implements ReservationRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function findByOrderId(string $orderId): ?Reservation
    {
        $row = $this->connection->fetchAssociative(
            'SELECT id, order_id, product_id, quantity, status FROM reservations WHERE order_id = ?',
            [$orderId]
        );

        if ($row === false) {
            return null;
        }

        return new Reservation(
            new ReservationId($row['id']),
            $row['order_id'],
            $row['product_id'],
            (int) $row['quantity'],
            InventoryStatus::from($row['status']),
        );
    }

    public function add(Reservation $reservation): void
    {
        $this->connection->insert('reservations', [
            'id' => $reservation->id->id,
            'order_id' => $reservation->orderId,
            'product_id' => $reservation->productId,
            'quantity' => $reservation->quantity,
            'status' => $reservation->status->value,
        ]);
    }

    public function update(Reservation $reservation): void
    {
        $this->connection->update('reservations', [
            'order_id' => $reservation->orderId,
            'product_id' => $reservation->productId,
            'quantity' => $reservation->quantity,
            'status' => $reservation->status->value,
        ], ['id' => $reservation->id->id]);
    }
}
