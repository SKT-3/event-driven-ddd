<?php

declare(strict_types=1);

namespace Edd\PaymentService\Domain;

enum PaymentStatus: string
{
    case CHARGED = 'charged';
    case REFUNDED = 'refunded';
    case FAILED = 'failed';
}
