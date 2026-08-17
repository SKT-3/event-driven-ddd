<?php

declare(strict_types=1);

namespace Edd\AnalyticsService\Domain;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'analytics_events')]
final class AnalyticsEvent
{
    #[ORM\Id]
    #[ORM\Column(type: 'string')]
    public string $id;

    #[ORM\Column(type: 'string')]
    public string $source;

    #[ORM\Column(type: 'string', name: 'detail_type')]
    public string $detailType;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    public array $payload;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    public DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        string $id,
        string $source,
        string $detailType,
        array $payload,
        DateTimeImmutable $createdAt,
    ) {
        $this->id = $id;
        $this->source = $source;
        $this->detailType = $detailType;
        $this->payload = $payload;
        $this->createdAt = $createdAt;
    }
}
