<?php

declare(strict_types=1);

namespace Edd\NotificationService\Application;

use Edd\NotificationService\Domain\Notification;

interface NotificationRepository
{
    public function add(Notification $notification): void;
}
