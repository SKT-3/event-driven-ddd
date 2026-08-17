<?php

declare(strict_types=1);

namespace Edd\OrderService\Domain;

interface OrderRepository
{
    public function add(Order $order): void;

    public function update(Order $order): void;

    public function findById(OrderId $id): ?Order;
}
