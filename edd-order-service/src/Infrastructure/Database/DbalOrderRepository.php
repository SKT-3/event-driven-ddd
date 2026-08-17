<?php

declare(strict_types=1);

namespace Edd\OrderService\Infrastructure\Database;

use Doctrine\DBAL\Connection;
use Edd\OrderService\Domain\Order;
use Edd\OrderService\Domain\OrderId;
use Edd\OrderService\Domain\OrderRepository;
use Edd\OrderService\Domain\OrderStatus;

final class DbalOrderRepository implements OrderRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function findById(OrderId $id): ?Order
    {
        $row = $this->connection->fetchAssociative(
            'SELECT id, customer_id, product_id, quantity, amount, status FROM orders WHERE id = ?',
            [$id->id]
        );

        if ($row === false) {
            return null;
        }

        return new Order(
            new OrderId($row['id']),
            $row['customer_id'],
            $row['product_id'],
            (int) $row['quantity'],
            (float) $row['amount'],
            OrderStatus::from($row['status']),
        );
    }

    public function add(Order $order): void
    {
        $this->connection->insert('orders', [
            'id' => $order->id->id,
            'customer_id' => $order->customerId,
            'product_id' => $order->productId,
            'quantity' => $order->quantity,
            'amount' => $order->amount,
            'status' => $order->status->value,
        ]);
    }

    public function update(Order $order): void
    {
        $this->connection->update('orders', [
            'customer_id' => $order->customerId,
            'product_id' => $order->productId,
            'quantity' => $order->quantity,
            'amount' => $order->amount,
            'status' => $order->status->value,
        ], ['id' => $order->id->id]);
    }
}
