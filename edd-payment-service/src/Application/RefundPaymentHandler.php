<?php
declare(strict_types=1);

namespace Edd\PaymentService\Application;

use Doctrine\DBAL\Connection;
use Edd\PaymentService\Domain\Payment;
use Edd\PaymentService\Domain\PaymentId;
use Edd\PaymentService\Domain\PaymentStatus;
use Edd\PaymentService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;

final class RefundPaymentHandler
{
    public function __construct(
        private Connection $connection,
        private Outbox $outbox,
    ) {
    }

    public function handle(RefundPayment $command): void
    {
        $this->connection->beginTransaction();
        try {
            $row = $this->connection->fetchAssociative(
                'SELECT id, order_id, amount, status FROM payments WHERE order_id = ?',
                [$command->orderId]
            );

            if (!$row) {
                throw new \RuntimeException('Payment not found');
            }

            $payment = new Payment(
                new PaymentId($row['id']),
                $row['order_id'],
                (float) $row['amount'],
                PaymentStatus::from($row['status']),
            );

            $payment->refund();

            $this->connection->update('payments', ['status' => $payment->status->value], ['id' => $payment->id->id]);

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($payment->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }
}
