<?php
declare(strict_types=1);

namespace Edd\InventoryService\Application;

use Doctrine\DBAL\Connection;
use Edd\InventoryService\Domain\InventoryStatus;
use Edd\InventoryService\Domain\Reservation;
use Edd\InventoryService\Domain\ReservationId;
use Edd\InventoryService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;

final class ReserveInventoryHandler
{
    public function __construct(
        private Connection $connection,
        private Outbox $outbox,
    ) {
    }

    public function handle(ReserveInventory $command): string
    {
        $this->connection->beginTransaction();
        try {
            $id = ReservationId::generate();

            if ($command->productId === 'FAIL' || $command->quantity > 100) {
                $reason = $command->productId === 'FAIL'
                    ? 'Product flagged as failure'
                    : 'Quantity exceeds 100';

                $reservation = Reservation::fail($id, $command->orderId, $command->productId, $command->quantity, $reason);
            } else {
                $reservation = Reservation::reserve($id, $command->orderId, $command->productId, $command->quantity);

                $this->connection->insert('reservations', [
                    'id' => $reservation->id->id,
                    'order_id' => $reservation->orderId,
                    'product_id' => $reservation->productId,
                    'quantity' => $reservation->quantity,
                    'status' => InventoryStatus::RESERVED->value,
                ]);
            }

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($reservation->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->connection->commit();

            return $reservation->id->id;
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }
}
