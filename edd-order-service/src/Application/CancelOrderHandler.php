<?php
declare(strict_types=1);

namespace Edd\OrderService\Application;

use Doctrine\DBAL\Connection;
use Edd\OrderService\Domain\Exception\OrderNotFoundException;
use Edd\OrderService\Domain\Order;
use Edd\OrderService\Domain\OrderId;
use Edd\OrderService\Domain\OrderStatus;
use Edd\OrderService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;

final class CancelOrderHandler
{
    public function __construct(
        private Connection $connection,
        private Outbox $outbox,
    ) {
    }

    public function handle(CancelOrder $command): void
    {
        $this->connection->beginTransaction();
        try {
            $row = $this->connection->fetchAssociative(
                'SELECT id, customer_id, product_id, quantity, amount, status FROM orders WHERE id = ?',
                [$command->orderId]
            );

            if (!$row) {
                throw OrderNotFoundException::forId($command->orderId);
            }

            $order = new Order(
                new OrderId($row['id']),
                $row['customer_id'],
                $row['product_id'],
                (int) $row['quantity'],
                (float) $row['amount'],
                OrderStatus::from($row['status']),
            );

            $order->cancel($command->reason);

            $this->connection->update('orders', ['status' => $order->status->value], ['id' => $order->id->id]);

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($order->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }
}
