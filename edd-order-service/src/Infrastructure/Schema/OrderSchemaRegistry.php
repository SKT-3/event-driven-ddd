<?php

declare(strict_types=1);

namespace Edd\OrderService\Infrastructure\Schema;

use Edd\OrderService\Infrastructure\Schema\Schema;
use Edd\OrderService\Infrastructure\Schema\SchemaRegistry;

final class OrderSchemaRegistry extends SchemaRegistry
{
    public function __construct()
    {
        $this->register(new Schema('OrderPlaced', '1.0', [
            'orderId' => 'string',
            'customerId' => 'string',
            'productId' => 'string',
            'quantity' => 'int',
            'amount' => 'float',
        ]));

        $this->register(new Schema('OrderConfirmed', '1.0', [
            'orderId' => 'string',
        ]));

        $this->register(new Schema('OrderCancelled', '1.0', [
            'orderId' => 'string',
            'reason' => 'string',
        ]));

        $this->register(new Schema('ConfirmOrder', '1.0', [
            'orderId' => 'string',
        ]));

        $this->register(new Schema('CancelOrder', '1.0', [
            'orderId' => 'string',
            'reason' => 'string',
        ]));
    }
}
