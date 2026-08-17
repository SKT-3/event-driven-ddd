<?php

declare(strict_types=1);

namespace Edd\Shared\Infrastructure\Database;

use Doctrine\ORM\EntityManager;

final class EntityManagerTransaction implements Transaction
{
    public function __construct(private EntityManager $entityManager)
    {
    }

    public function begin(): void
    {
        $this->entityManager->beginTransaction();
    }

    public function commit(): void
    {
        $this->entityManager->flush();
        $this->entityManager->commit();
    }

    public function rollBack(): void
    {
        $this->entityManager->close();
        $this->entityManager->rollback();
    }
}
