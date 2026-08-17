<?php
declare(strict_types=1);

namespace Edd\InventoryService\Application;

use Doctrine\DBAL\Connection;
use Edd\InventoryService\Domain\InventoryStatus;
use Edd\InventoryService\Domain\Reservation;
use Edd\InventoryService\Domain\ReservationId;
use Edd\InventoryService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;

final class ReleaseInventoryHandler
{
    public function __construct(
        private Connection $connection,
        private Outbox $outbox,
    ) {
    }

    public function handle(ReleaseInventory $command): void
    {
        $this->connection->beginTransaction();
        try {
            $row = $this->connection->fetchAssociative(
                'SELECT id, order_id, product_id, quantity, status FROM reservations WHERE order_id = ?',
                [$command->orderId]
            );

            if (!$row) {
                throw new \RuntimeException('Reservation not found');
            }

            $reservation = new Reservation(
                new ReservationId($row['id']),
                $row['order_id'],
                $row['product_id'],
                (int) $row['quantity'],
                InventoryStatus::from($row['status']),
            );

            $reservation->release();

            $this->connection->update('reservations', ['status' => InventoryStatus::RELEASED->value], ['id' => $reservation->id->id]);

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($reservation->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }
}
