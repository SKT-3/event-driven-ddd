<?php

declare(strict_types=1);

namespace Edd\InventoryService\Application;

/**
 * @phpstan-type ReleaseInventoryPayload array{orderId: string}
 */
final class ReleaseInventory
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $correlationId,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromPayload(array $payload, string $correlationId): self
    {
        return new self(
            InventoryPayload::requireString($payload, 'orderId'),
            $correlationId,
        );
    }

    /**
     * @return array{orderId: string, correlationId: string}
     */
    public function toPayload(): array
    {
        return [
            'orderId' => $this->orderId,
            'correlationId' => $this->correlationId,
        ];
    }
}
