<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Schema;

use Edd\SagaOrchestrator\Infrastructure\Schema\Schema;
use Edd\SagaOrchestrator\Infrastructure\Schema\SchemaRegistry;

final class SagaSchemaRegistry extends SchemaRegistry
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

        $this->register(new Schema('InventoryReserved', '1.0', [
            'orderId' => 'string',
            'productId' => 'string',
            'quantity' => 'int',
            'reservationId' => 'string',
        ]));

        $this->register(new Schema('InventoryReservationFailed', '1.0', [
            'orderId' => 'string',
            'productId' => 'string',
            'quantity' => 'int',
            'reason' => 'string',
        ]));

        $this->register(new Schema('PaymentCharged', '1.0', [
            'orderId' => 'string',
            'amount' => 'float',
        ]));

        $this->register(new Schema('PaymentFailed', '1.0', [
            'orderId' => 'string',
            'reason' => 'string',
        ]));

        $this->register(new Schema('InventoryReleased', '1.0', [
            'orderId' => 'string',
            'productId' => 'string',
            'quantity' => 'int',
            'reservationId' => 'string',
        ]));

        $this->register(new Schema('OrderConfirmed', '1.0', [
            'orderId' => 'string',
        ]));

        $this->register(new Schema('OrderCancelled', '1.0', [
            'orderId' => 'string',
            'reason' => 'string',
        ]));
    }
}
