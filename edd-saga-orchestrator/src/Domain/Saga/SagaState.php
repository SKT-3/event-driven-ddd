<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Domain\Saga;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'saga')]
final class SagaState
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', name: 'id')]
    public string $sagaId;

    #[ORM\Column(type: 'string', name: 'aggregate_id')]
    public string $aggregateId;

    #[ORM\Column(enumType: SagaStatus::class)]
    public SagaStatus $status;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    public array $context;

    #[ORM\Column(type: 'integer')]
    public int $version;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    public DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', name: 'updated_at')]
    public DateTimeImmutable $updatedAt;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        string $sagaId,
        string $aggregateId,
        SagaStatus $status,
        array $context,
        int $version = 0,
        ?DateTimeImmutable $createdAt = null,
        ?DateTimeImmutable $updatedAt = null,
    ) {
        $this->sagaId = $sagaId;
        $this->aggregateId = $aggregateId;
        $this->status = $status;
        $this->context = $context;
        $this->version = $version;
        $this->createdAt = $createdAt ?? new DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new DateTimeImmutable();
    }
}
