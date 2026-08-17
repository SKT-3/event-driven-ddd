<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain;

interface OrderRepository
{
    public function save(Order $order): void;

    public function findById(OrderId $id): ?Order;
}
