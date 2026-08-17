<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Saga;

use Doctrine\ORM\EntityManager;
use Edd\Shared\SagaState;
use Edd\SagaOrchestrator\Domain\Saga\SagaRepository;

final class DoctrineSagaRepository implements SagaRepository
{
    public function __construct(private EntityManager $entityManager)
    {
    }

    public function add(SagaState $state): void
    {
        $this->entityManager->persist($state);
    }

    public function update(SagaState $state): void
    {
        $state->updatedAt = new \DateTimeImmutable();
        $this->entityManager->persist($state);
    }

    public function findByOrderId(string $orderId): ?SagaState
    {
        return $this->entityManager->getRepository(SagaState::class)->findOneBy(
            ['aggregateId' => $orderId],
            ['createdAt' => 'DESC'],
        );
    }
}
