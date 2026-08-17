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

    public function save(Reservation $reservation): void
    {
        $data = [
            'id' => $reservation->id->id,
            'order_id' => $reservation->orderId,
            'product_id' => $reservation->productId,
            'quantity' => $reservation->quantity,
            'status' => $reservation->status->value,
        ];

        $exists = $this->connection->fetchOne('SELECT 1 FROM reservations WHERE id = ?', [$reservation->id->id]);

        if ($exists) {
            $this->connection->update('reservations', $data, ['id' => $reservation->id->id]);
        } else {
            $this->connection->insert('reservations', $data);
        }
    }
}
