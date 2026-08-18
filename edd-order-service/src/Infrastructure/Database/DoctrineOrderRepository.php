<?php

declare(strict_types=1);

namespace Edd\OrderService\Infrastructure\Database;

use Doctrine\ORM\EntityManager;
use Edd\OrderService\Domain\Exception\OrderNotFoundException;
use Edd\OrderService\Domain\Order;
use Edd\OrderService\Domain\OrderId;
use Edd\OrderService\Domain\OrderRepository;

final class DoctrineOrderRepository implements OrderRepository
{
    public function __construct(private EntityManager $entityManager)
    {
    }

    public function add(Order $order): void
    {
        $this->entityManager->persist($order);
    }

    public function update(Order $order): void
    {
        $this->entityManager->persist($order);
    }

    public function getById(OrderId $id): Order
    {
        $result = $this->entityManager->find(Order::class, $id->id);

        if (!$result instanceof Order) {
            throw OrderNotFoundException::forId($id->id);
        }

        return $result;
    }
}
