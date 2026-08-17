<?php
declare(strict_types=1);

namespace Edd\OrderService\Application;

use Doctrine\DBAL\Connection;
use Edd\OrderService\Domain\Order;
use Edd\OrderService\Domain\OrderId;
use Edd\OrderService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;

final class PlaceOrderHandler
{
    public function __construct(
        private Connection $connection,
        private Outbox $outbox,
    ) {
    }

    public function handle(PlaceOrder $command): string
    {
        $this->connection->beginTransaction();
        try {
            $id = OrderId::generate();
            $order = Order::place($id, $command->customerId, $command->productId, $command->quantity, $command->amount);

            $this->connection->insert('orders', [
                'id' => $order->id->id,
                'customer_id' => $order->customerId,
                'product_id' => $order->productId,
                'quantity' => $order->quantity,
                'amount' => $order->amount,
                'status' => $order->status->value,
            ]);

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($order->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->connection->commit();

            return $id->id;
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }
}
