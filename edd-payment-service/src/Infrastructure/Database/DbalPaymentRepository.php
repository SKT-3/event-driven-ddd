<?php

declare(strict_types=1);

namespace Edd\PaymentService\Infrastructure\Database;

use Doctrine\DBAL\Connection;
use Edd\PaymentService\Domain\Payment;
use Edd\PaymentService\Domain\PaymentId;
use Edd\PaymentService\Domain\PaymentRepository;
use Edd\PaymentService\Domain\PaymentStatus;

final class DbalPaymentRepository implements PaymentRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function findByOrderId(string $orderId): ?Payment
    {
        $row = $this->connection->fetchAssociative(
            'SELECT id, order_id, amount, status FROM payments WHERE order_id = ?',
            [$orderId]
        );

        if ($row === false) {
            return null;
        }

        return new Payment(
            new PaymentId($row['id']),
            $row['order_id'],
            (float) $row['amount'],
            PaymentStatus::from($row['status']),
        );
    }

    public function add(Payment $payment): void
    {
        $this->connection->insert('payments', [
            'id' => $payment->id->id,
            'order_id' => $payment->orderId,
            'amount' => $payment->amount,
            'status' => $payment->status->value,
        ]);
    }

    public function update(Payment $payment): void
    {
        $this->connection->update('payments', [
            'order_id' => $payment->orderId,
            'amount' => $payment->amount,
            'status' => $payment->status->value,
        ], ['id' => $payment->id->id]);
    }
}
