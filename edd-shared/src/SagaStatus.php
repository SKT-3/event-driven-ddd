<?php

declare(strict_types=1);

namespace Edd\Shared;

enum SagaStatus: string
{
    case STARTED = 'started';
    case INVENTORY_RESERVED = 'inventory_reserved';
    case PAYMENT_CHARGED = 'payment_charged';
    case CONFIRMED = 'confirmed';
    case COMPENSATING = 'compensating';
    case COMPENSATED = 'compensated';
    case FAILED = 'failed';
}
