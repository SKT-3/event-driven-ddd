<?php

declare(strict_types=1);

namespace Edd\NotificationService\Infrastructure\Database;

use Doctrine\ORM\EntityManager;
use Edd\NotificationService\Application\NotificationRepository;
use Edd\NotificationService\Domain\Notification;

final class DoctrineNotificationRepository implements NotificationRepository
{
    public function __construct(private EntityManager $entityManager)
    {
    }

    public function add(Notification $notification): void
    {
        $this->entityManager->persist($notification);
    }
}
