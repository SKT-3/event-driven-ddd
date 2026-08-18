<?php

declare(strict_types=1);

namespace Edd\PaymentService\Infrastructure\Schema;

use Edd\PaymentService\Infrastructure\Schema\Schema;
use Edd\PaymentService\Infrastructure\Schema\SchemaRegistry;

final class PaymentSchemaRegistry extends SchemaRegistry
{
    public function __construct()
    {
        $this->register(new Schema('PaymentCharged', '1.0', [
            'orderId' => 'string',
            'amount' => 'float',
        ]));

        $this->register(new Schema('PaymentFailed', '1.0', [
            'orderId' => 'string',
            'reason' => 'string',
        ]));

        $this->register(new Schema('PaymentRefunded', '1.0', [
            'orderId' => 'string',
        ]));

        $this->register(new Schema('ChargePayment', '1.0', [
            'orderId' => 'string',
            'amount' => 'float',
        ]));

        $this->register(new Schema('RefundPayment', '1.0', [
            'orderId' => 'string',
        ]));
    }
}
