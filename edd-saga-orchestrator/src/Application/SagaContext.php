<?php

declare(strict_types=1);

namespace Edd\SagaOrchestrator\Application;

use Edd\SagaOrchestrator\Application\Events\SagaPayload;

final class SagaContext
{
    public readonly string $orderId;
    public readonly string $customerId;
    public readonly string $productId;
    public readonly int $quantity;
    public readonly float $amount;

    /**
     * @param array<string, mixed> $context
     */
    public function __construct(array $context)
    {
        $this->orderId = SagaPayload::requireString($context, 'orderId');
        $this->customerId = SagaPayload::requireString($context, 'customerId');
        $this->productId = SagaPayload::requireString($context, 'productId');
        $this->quantity = SagaPayload::requireInt($context, 'quantity');
        $this->amount = SagaPayload::requireFloat($context, 'amount');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'orderId' => $this->orderId,
            'customerId' => $this->customerId,
            'productId' => $this->productId,
            'quantity' => $this->quantity,
            'amount' => $this->amount,
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function fromArray(array $context): self
    {
        return new self($context);
    }
}
