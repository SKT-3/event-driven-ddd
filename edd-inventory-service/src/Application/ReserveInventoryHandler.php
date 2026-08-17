<?php

declare(strict_types=1);

namespace Edd\InventoryService\Application;

use Edd\InventoryService\Domain\Reservation;
use Edd\InventoryService\Domain\ReservationId;
use Edd\InventoryService\Domain\ReservationRepository;
use Edd\InventoryService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;
use Edd\Shared\Infrastructure\Database\Transaction;

final class ReserveInventoryHandler
{
    public function __construct(
        private ReservationRepository $reservationRepository,
        private Transaction $transaction,
        private Outbox $outbox,
    ) {
    }

    public function handle(ReserveInventory $command): string
    {
        $this->transaction->begin();
        try {
            $id = ReservationId::generate();

            if ($command->productId === 'FAIL' || $command->quantity > 100) {
                $reason = $command->productId === 'FAIL'
                    ? 'Product flagged as failure'
                    : 'Quantity exceeds 100';

                $reservation = Reservation::fail($id, $command->orderId, $command->productId, $command->quantity, $reason);
            } else {
                $reservation = Reservation::reserve($id, $command->orderId, $command->productId, $command->quantity);
            }

            $this->reservationRepository->save($reservation);

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($reservation->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->transaction->commit();

            return $reservation->id->id;
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            throw $e;
        }
    }
}
