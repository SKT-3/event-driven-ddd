<?php

declare(strict_types=1);

namespace Edd\NotificationService\Application;

use DateTimeImmutable;
use Edd\Shared\EventEnvelope;

/**
 * Anti-corruption DTO: the notification service records incoming facts using
 * its own local representation instead of upstream service types.
 */
final class NotificationRecord
{
    /**
     * @param array<string, mixed> $content
     */
    public function __construct(
        public readonly string $messageId,
        public readonly string $eventType,
        public readonly array $content,
        public readonly DateTimeImmutable $receivedAt,
    ) {
    }

    public static function fromEnvelope(EventEnvelope $envelope): self
    {
        return new self(
            $envelope->messageId->id,
            $envelope->eventType,
            $envelope->toArray(),
            new DateTimeImmutable(),
        );
    }
}
