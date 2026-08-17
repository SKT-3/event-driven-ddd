<?php
declare(strict_types=1);

namespace Edd\PaymentService\Application;

use Doctrine\DBAL\Connection;
use Edd\PaymentService\Domain\Payment;
use Edd\PaymentService\Domain\PaymentId;
use Edd\PaymentService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;

final class ChargePaymentHandler
{
    public function __construct(
        private Connection $connection,
        private Outbox $outbox,
    ) {
    }

    public function handle(ChargePayment $command): string
    {
        $this->connection->beginTransaction();
        try {
            $id = PaymentId::generate();

            if ($command->amount >= 1000.0 || \str_starts_with($command->orderId, 'FAIL')) {
                $reason = $command->amount >= 1000.0
                    ? 'Payment amount exceeds limit'
                    : 'Order flagged for failure';

                $payment = Payment::fail($id, $command->orderId, $reason);

                $correlationId = new CorrelationId($command->correlationId);
                foreach ($payment->releaseEvents() as $event) {
                    $this->outbox->append($event, $correlationId);
                }

                $this->connection->commit();

                return $id->id;
            }

            $payment = Payment::charge($id, $command->orderId, $command->amount);

            $this->connection->insert('payments', [
                'id' => $payment->id->id,
                'order_id' => $payment->orderId,
                'amount' => $payment->amount,
                'status' => $payment->status->value,
            ]);

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($payment->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->connection->commit();

            return $id->id;
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }
}
