<?php

declare(strict_types=1);

namespace Edd\InventoryService\Infrastructure\Schema;

use Edd\InventoryService\Infrastructure\Schema\Schema;
use Edd\InventoryService\Infrastructure\Schema\SchemaRegistry;

final class InventorySchemaRegistry extends SchemaRegistry
{
    public function __construct()
    {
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

        $this->register(new Schema('InventoryReleased', '1.0', [
            'orderId' => 'string',
            'productId' => 'string',
            'quantity' => 'int',
            'reservationId' => 'string',
        ]));

        $this->register(new Schema('ReserveInventory', '1.0', [
            'orderId' => 'string',
            'productId' => 'string',
            'quantity' => 'int',
        ]));

        $this->register(new Schema('ReleaseInventory', '1.0', [
            'orderId' => 'string',
        ]));
    }
}
