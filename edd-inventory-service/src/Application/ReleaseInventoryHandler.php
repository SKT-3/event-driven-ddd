<?php

declare(strict_types=1);

namespace Edd\InventoryService\Application;

use Edd\InventoryService\Domain\Exception\ReservationNotFoundException;
use Edd\InventoryService\Domain\ReservationRepository;
use Edd\InventoryService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;
use Edd\Shared\Infrastructure\Database\Transaction;

final class ReleaseInventoryHandler
{
    public function __construct(
        private ReservationRepository $reservationRepository,
        private Transaction $transaction,
        private Outbox $outbox,
    ) {
    }

    public function handle(ReleaseInventory $command): void
    {
        $this->transaction->begin();
        try {
            $reservation = $this->reservationRepository->findByOrderId($command->orderId);

            if ($reservation === null) {
                throw ReservationNotFoundException::forOrderId($command->orderId);
            }

            $reservation->release();

            $this->reservationRepository->update($reservation);

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($reservation->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->transaction->commit();
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            throw $e;
        }
    }
}
