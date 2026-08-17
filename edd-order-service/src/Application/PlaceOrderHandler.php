<?php

declare(strict_types=1);

namespace Edd\OrderService\Application;

use Edd\OrderService\Domain\Order;
use Edd\OrderService\Domain\OrderId;
use Edd\OrderService\Domain\OrderRepository;
use Edd\OrderService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;
use Edd\Shared\Infrastructure\Database\Transaction;

final class PlaceOrderHandler
{
    public function __construct(
        private OrderRepository $orderRepository,
        private Transaction $transaction,
        private Outbox $outbox,
    ) {
    }

    public function handle(PlaceOrder $command): string
    {
        $this->transaction->begin();
        try {
            $id = OrderId::generate();
            $order = Order::place($id, $command->customerId, $command->productId, $command->quantity, $command->amount);

            $this->orderRepository->save($order);

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($order->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->transaction->commit();

            return $id->id;
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            throw $e;
        }
    }
}
