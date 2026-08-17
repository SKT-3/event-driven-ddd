<?php

declare(strict_types=1);

namespace Edd\PaymentService\Application;

use Edd\PaymentService\Domain\Payment;
use Edd\PaymentService\Domain\PaymentId;
use Edd\PaymentService\Domain\PaymentRepository;
use Edd\PaymentService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;
use Edd\Shared\Infrastructure\Database\Transaction;

final class ChargePaymentHandler
{
    public function __construct(
        private PaymentRepository $paymentRepository,
        private Transaction $transaction,
        private Outbox $outbox,
    ) {
    }

    public function handle(ChargePayment $command): string
    {
        $this->transaction->begin();
        try {
            $id = PaymentId::generate();

            if ($command->amount >= 1000.0 || \str_starts_with($command->orderId, 'FAIL')) {
                $reason = $command->amount >= 1000.0
                    ? 'Payment amount exceeds limit'
                    : 'Order flagged for failure';

                $payment = Payment::fail($id, $command->orderId, $reason);
            } else {
                $payment = Payment::charge($id, $command->orderId, $command->amount);
            }

            $this->paymentRepository->save($payment);

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($payment->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->transaction->commit();

            return $id->id;
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            throw $e;
        }
    }
}
