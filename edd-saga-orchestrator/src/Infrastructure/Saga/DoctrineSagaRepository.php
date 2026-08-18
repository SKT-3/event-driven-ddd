<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Infrastructure\Saga;

use Doctrine\ORM\EntityManager;
use Edd\SagaOrchestrator\Domain\Exception\SagaNotFoundException;
use Edd\SagaOrchestrator\Domain\Saga\SagaRepository;
use Edd\SagaOrchestrator\Domain\Saga\SagaState;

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

    public function getByOrderId(string $orderId): SagaState
    {
        $result = $this->entityManager->getRepository(SagaState::class)->findOneBy(
            ['aggregateId' => $orderId],
            ['createdAt' => 'DESC'],
        );

        if (!$result instanceof SagaState) {
            throw SagaNotFoundException::forOrderId($orderId);
        }

        return $result;
    }
}
