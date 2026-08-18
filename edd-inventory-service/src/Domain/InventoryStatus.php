<?php

declare(strict_types=1);

namespace Edd\InventoryService\Domain;

enum InventoryStatus: string
{
    case RESERVED = 'reserved';
    case RELEASED = 'released';
    case FAILED = 'failed';
}
