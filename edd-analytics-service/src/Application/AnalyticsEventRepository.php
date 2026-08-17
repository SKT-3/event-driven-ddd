<?php

declare(strict_types=1);

namespace Edd\AnalyticsService\Application;

use Edd\AnalyticsService\Domain\AnalyticsEvent;

interface AnalyticsEventRepository
{
    public function add(AnalyticsEvent $event): void;
}
