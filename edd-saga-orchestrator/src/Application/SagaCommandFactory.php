<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application;

use Edd\Shared\CorrelationId;

final class SagaCommandFactory
{
    public function reserveInventory(string $sagaId, string $orderId, string $productId, int $quantity, CorrelationId $correlationId): SagaCommand
    {
        return new SagaCommand($sagaId, 'ReserveInventory', [
            'orderId' => $orderId,
            'productId' => $productId,
            'quantity' => $quantity,
        ], $correlationId);
    }

    public function chargePayment(string $sagaId, string $orderId, float $amount, CorrelationId $correlationId): SagaCommand
    {
        return new SagaCommand($sagaId, 'ChargePayment', [
            'orderId' => $orderId,
            'amount' => $amount,
        ], $correlationId);
    }

    public function confirmOrder(string $sagaId, string $orderId, CorrelationId $correlationId): SagaCommand
    {
        return new SagaCommand($sagaId, 'ConfirmOrder', [
            'orderId' => $orderId,
        ], $correlationId);
    }

    public function cancelOrder(string $sagaId, string $orderId, string $reason, CorrelationId $correlationId): SagaCommand
    {
        return new SagaCommand($sagaId, 'CancelOrder', [
            'orderId' => $orderId,
            'reason' => $reason,
        ], $correlationId);
    }

    public function releaseInventory(string $sagaId, string $orderId, CorrelationId $correlationId): SagaCommand
    {
        return new SagaCommand($sagaId, 'ReleaseInventory', [
            'orderId' => $orderId,
        ], $correlationId);
    }
}
