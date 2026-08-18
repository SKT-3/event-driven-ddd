<?php

declare(strict_types=1);

namespace Edd\PaymentService\Infrastructure\Database;

use Doctrine\ORM\EntityManager;
use Edd\PaymentService\Domain\Payment;
use Edd\PaymentService\Domain\PaymentRepository;

final class DoctrinePaymentRepository implements PaymentRepository
{
    public function __construct(private EntityManager $entityManager)
    {
    }

    public function add(Payment $payment): void
    {
        $this->entityManager->persist($payment);
    }

    public function update(Payment $payment): void
    {
        $this->entityManager->persist($payment);
    }

    public function findByOrderId(string $orderId): ?Payment
    {
        $result = $this->entityManager->getRepository(Payment::class)->findOneBy(['orderId' => $orderId]);

        return $result instanceof Payment ? $result : null;
    }
}
