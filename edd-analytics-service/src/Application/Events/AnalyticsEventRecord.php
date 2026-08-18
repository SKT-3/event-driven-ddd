<?php

declare(strict_types=1);

namespace Edd\AnalyticsService\Application\Events;

use DateTimeImmutable;
use Edd\Shared\EventEnvelope;

/**
 * Anti-corruption DTO: the analytics service records incoming facts using
 * its own local representation instead of upstream service types.
 */
final class AnalyticsEventRecord
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly string $messageId,
        public readonly string $source,
        public readonly string $detailType,
        public readonly array $payload,
        public readonly DateTimeImmutable $recordedAt,
    ) {
    }

    /**
     * @param array<string, mixed> $detail
     */
    public static function fromEnvelope(EventEnvelope $envelope, string $source, string $detailType, array $detail): self
    {
        return new self(
            $envelope->messageId->id,
            $source,
            $detailType,
            $detail,
            new DateTimeImmutable(),
        );
    }
}
