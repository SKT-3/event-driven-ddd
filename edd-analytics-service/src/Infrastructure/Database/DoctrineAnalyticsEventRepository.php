<?php

declare(strict_types=1);

namespace Edd\AnalyticsService\Infrastructure\Database;

use Doctrine\ORM\EntityManager;
use Edd\AnalyticsService\Application\AnalyticsEventRepository;
use Edd\AnalyticsService\Domain\AnalyticsEvent;

final class DoctrineAnalyticsEventRepository implements AnalyticsEventRepository
{
    public function __construct(private EntityManager $entityManager)
    {
    }

    public function add(AnalyticsEvent $event): void
    {
        $this->entityManager->persist($event);
    }
}
