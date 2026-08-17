<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application;

use Edd\Shared\CorrelationId;
use Edd\Shared\SagaCommand;
use Edd\Shared\SagaState;
use Edd\Shared\SagaStatus;
use Edd\SagaOrchestrator\Domain\Exception\SagaNotFoundException;
use Edd\SagaOrchestrator\Domain\Saga\SagaRepository;
use Edd\SagaOrchestrator\Infrastructure\Saga\SagaCommandOutbox;
use Edd\Shared\Infrastructure\Database\Transaction;

final class SagaOrchestrator
{
    public function __construct(
        private Transaction $transaction,
        private SagaRepository $repository,
        private SagaCommandOutbox $outbox,
    ) {
    }

    public function onOrderPlaced(array $payload, CorrelationId $correlationId): void
    {
        $sagaId = bin2hex(random_bytes(16));
        $state = new SagaState(
            $sagaId,
            $payload['orderId'],
            SagaStatus::STARTED,
            $payload,
            1,
        );

        $this->transaction->begin();
        try {
            $this->repository->add($state);
            $this->outbox->append(new SagaCommand(
                $sagaId,
                'ReserveInventory',
                [
                    'orderId' => $payload['orderId'],
                    'productId' => $payload['productId'],
                    'quantity' => $payload['quantity'],
                ],
                $correlationId,
            ), $correlationId);
            $this->transaction->commit();
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            throw $e;
        }
    }

    public function onInventoryReserved(string $orderId, CorrelationId $correlationId): void
    {
        $this->transition($orderId, function (SagaState $state) use ($correlationId) {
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

    public function onInventoryReservationFailed(string $orderId, CorrelationId $correlationId): void
    {
        $this->transition($orderId, function (SagaState $state) use ($correlationId) {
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

    public function onPaymentCharged(string $orderId, CorrelationId $correlationId): void
    {
        $this->transition($orderId, function (SagaState $state) use ($correlationId) {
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

    public function onPaymentFailed(string $orderId, CorrelationId $correlationId): void
    {
        $this->transition($orderId, function (SagaState $state) use ($correlationId) {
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

    public function onInventoryReleased(string $orderId, CorrelationId $correlationId): void
    {
        $this->transition($orderId, function (SagaState $state) use ($correlationId) {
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

    public function onOrderConfirmed(string $orderId): void
    {
        $this->transition($orderId, function (SagaState $state) {
            $state->status = SagaStatus::CONFIRMED;
        });
    }

    public function onOrderCancelled(string $orderId): void
    {
        $this->transition($orderId, function (SagaState $state) {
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
