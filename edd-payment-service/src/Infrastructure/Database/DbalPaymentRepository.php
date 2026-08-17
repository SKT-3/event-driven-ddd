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

    public function save(Payment $payment): void
    {
        $data = [
            'id' => $payment->id->id,
            'order_id' => $payment->orderId,
            'amount' => $payment->amount,
            'status' => $payment->status->value,
        ];

        $exists = $this->connection->fetchOne('SELECT 1 FROM payments WHERE id = ?', [$payment->id->id]);

        if ($exists) {
            $this->connection->update('payments', $data, ['id' => $payment->id->id]);
        } else {
            $this->connection->insert('payments', $data);
        }
    }
}
