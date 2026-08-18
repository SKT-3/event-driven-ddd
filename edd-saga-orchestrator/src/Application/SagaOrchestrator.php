<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application;

use Edd\SagaOrchestrator\Application\Events\SagaInventoryReleased;
use Edd\SagaOrchestrator\Application\Events\SagaInventoryReservationFailed;
use Edd\SagaOrchestrator\Application\Events\SagaInventoryReserved;
use Edd\SagaOrchestrator\Application\Events\SagaOrderCancelled;
use Edd\SagaOrchestrator\Application\Events\SagaOrderConfirmed;
use Edd\SagaOrchestrator\Application\Events\SagaOrderPlaced;
use Edd\SagaOrchestrator\Application\Events\SagaPaymentCharged;
use Edd\SagaOrchestrator\Application\Events\SagaPaymentFailed;
use Edd\SagaOrchestrator\Domain\Exception\SagaNotFoundException;
use Edd\SagaOrchestrator\Domain\Saga\SagaRepository;
use Edd\SagaOrchestrator\Infrastructure\Saga\SagaCommandOutbox;
use Edd\Shared\CorrelationId;
use Edd\Shared\SagaCommand;
use Edd\Shared\SagaState;
use Edd\Shared\SagaStatus;
use Edd\Shared\Infrastructure\Database\Transaction;

final class SagaOrchestrator
{
    public function __construct(
        private Transaction $transaction,
        private SagaRepository $repository,
        private SagaCommandOutbox $outbox,
    ) {
    }

    public function onOrderPlaced(SagaOrderPlaced $event, CorrelationId $correlationId): void
    {
        $sagaId = bin2hex(random_bytes(16));
        $state = new SagaState(
            $sagaId,
            $event->orderId,
            SagaStatus::STARTED,
            $event->toPayload(),
            1,
        );

        $this->transaction->begin();
        try {
            $this->repository->add($state);
            $this->outbox->append(new SagaCommand(
                $sagaId,
                'ReserveInventory',
                [
                    'orderId' => $event->orderId,
                    'productId' => $event->productId,
                    'quantity' => $event->quantity,
                ],
                $correlationId,
            ), $correlationId);
            $this->transaction->commit();
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            throw $e;
        }
    }

    public function onInventoryReserved(SagaInventoryReserved $event, CorrelationId $correlationId): void
    {
        $this->transition($event->orderId, function (SagaState $state) use ($correlationId) {
            $state->status = SagaStatus::INVENTORY_RESERVED;
            $this->outbox->append(new SagaCommand(
                $state->sagaId,
                'ChargePayment',
                [
                    'orderId' => $state->aggregateId,
                    'amount' => $state->context['amount'],
                ],
                $correlationId,
            ), $correlationId);
        });
    }

    public function onInventoryReservationFailed(SagaInventoryReservationFailed $event, CorrelationId $correlationId): void
    {
        $this->transition($event->orderId, function (SagaState $state) use ($correlationId) {
            $state->status = SagaStatus::FAILED;
            $this->outbox->append(new SagaCommand(
                $state->sagaId,
                'CancelOrder',
                [
                    'orderId' => $state->aggregateId,
                    'reason' => 'Inventory reservation failed',
                ],
                $correlationId,
            ), $correlationId);
        });
    }

    public function onPaymentCharged(SagaPaymentCharged $event, CorrelationId $correlationId): void
    {
        $this->transition($event->orderId, function (SagaState $state) use ($correlationId) {
            $state->status = SagaStatus::PAYMENT_CHARGED;
            $this->outbox->append(new SagaCommand(
                $state->sagaId,
                'ConfirmOrder',
                [
                    'orderId' => $state->aggregateId,
                ],
                $correlationId,
            ), $correlationId);
        });
    }

    public function onPaymentFailed(SagaPaymentFailed $event, CorrelationId $correlationId): void
    {
        $this->transition($event->orderId, function (SagaState $state) use ($correlationId) {
            $state->status = SagaStatus::COMPENSATING;
            $this->outbox->append(new SagaCommand(
                $state->sagaId,
                'ReleaseInventory',
                [
                    'orderId' => $state->aggregateId,
                ],
                $correlationId,
            ), $correlationId);
        });
    }

    public function onInventoryReleased(SagaInventoryReleased $event, CorrelationId $correlationId): void
    {
        $this->transition($event->orderId, function (SagaState $state) use ($correlationId) {
            $this->outbox->append(new SagaCommand(
                $state->sagaId,
                'CancelOrder',
                [
                    'orderId' => $state->aggregateId,
                    'reason' => 'Payment failed, inventory released',
                ],
                $correlationId,
            ), $correlationId);
        });
    }

    public function onOrderConfirmed(SagaOrderConfirmed $event): void
    {
        $this->transition($event->orderId, function (SagaState $state) {
            $state->status = SagaStatus::CONFIRMED;
        });
    }

    public function onOrderCancelled(SagaOrderCancelled $event): void
    {
        $this->transition($event->orderId, function (SagaState $state) {
            $state->status = $state->status === SagaStatus::COMPENSATING
                ? SagaStatus::COMPENSATED
                : SagaStatus::FAILED;
        });
    }

    private function transition(string $orderId, \Closure $action): void
    {
        $this->transaction->begin();
        try {
            $state = $this->repository->findByOrderId($orderId);

            if ($state === null) {
                throw SagaNotFoundException::forOrderId($orderId);
            }

            $state->version++;
            $action($state);
            $this->repository->update($state);

            $this->transaction->commit();
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            throw $e;
        }
    }
}
