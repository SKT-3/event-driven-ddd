<?php

declare(strict_types=1);

namespace Edd\NotificationService\Domain;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'notifications')]
final class Notification
{
    #[ORM\Id]
    #[ORM\Column(type: 'string')]
    public string $id;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    public array $content;

    #[ORM\Column(type: 'string')]
    public string $status;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    public DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed> $content
     */
    public function __construct(
        string $id,
        array $content,
        string $status,
        DateTimeImmutable $createdAt,
    ) {
        $this->id = $id;
        $this->content = $content;
        $this->status = $status;
        $this->createdAt = $createdAt;
    }
}
