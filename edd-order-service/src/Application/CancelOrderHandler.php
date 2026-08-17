<?php

declare(strict_types=1);

namespace Edd\OrderService\Application;

use Edd\OrderService\Domain\Exception\OrderNotFoundException;
use Edd\OrderService\Domain\OrderId;
use Edd\OrderService\Domain\OrderRepository;
use Edd\OrderService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;
use Edd\Shared\Infrastructure\Database\Transaction;

final class CancelOrderHandler
{
    public function __construct(
        private OrderRepository $orderRepository,
        private Transaction $transaction,
        private Outbox $outbox,
    ) {
    }

    public function handle(CancelOrder $command): void
    {
        $this->transaction->begin();
        try {
            $order = $this->orderRepository->findById(new OrderId($command->orderId));

            if ($order === null) {
                throw OrderNotFoundException::forId($command->orderId);
            }

            $order->cancel($command->reason);

            $this->orderRepository->update($order);

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($order->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->transaction->commit();
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            throw $e;
        }
    }
}
