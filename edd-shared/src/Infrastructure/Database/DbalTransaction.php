<?php

declare(strict_types=1);

namespace Edd\Shared\Infrastructure\Database;

use Doctrine\DBAL\Connection;

final class DbalTransaction implements Transaction
{
    public function __construct(private Connection $connection)
    {
    }

    public function begin(): void
    {
        $this->connection->beginTransaction();
    }

    public function commit(): void
    {
        $this->connection->commit();
    }

    public function rollBack(): void
    {
        $this->connection->rollBack();
    }
}
