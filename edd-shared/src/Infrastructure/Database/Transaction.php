<?php

declare(strict_types=1);

namespace Edd\Shared\Infrastructure\Database;

interface Transaction
{
    public function begin(): void;

    public function commit(): void;

    public function rollBack(): void;
}
