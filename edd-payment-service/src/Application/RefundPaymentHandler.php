<?php

declare(strict_types=1);

namespace Edd\PaymentService\Application;

use Edd\PaymentService\Domain\Exception\PaymentNotFoundException;
use Edd\PaymentService\Domain\PaymentRepository;
use Edd\PaymentService\Infrastructure\Outbox\Outbox;
use Edd\Shared\CorrelationId;
use Edd\Shared\Infrastructure\Database\Transaction;

final class RefundPaymentHandler
{
    public function __construct(
        private PaymentRepository $paymentRepository,
        private Transaction $transaction,
        private Outbox $outbox,
    ) {
    }

    public function handle(RefundPayment $command): void
    {
        $this->transaction->begin();
        try {
            $payment = $this->paymentRepository->findByOrderId($command->orderId);

            if ($payment === null) {
                throw PaymentNotFoundException::forOrderId($command->orderId);
            }

            $payment->refund();

            $this->paymentRepository->update($payment);

            $correlationId = new CorrelationId($command->correlationId);
            foreach ($payment->releaseEvents() as $event) {
                $this->outbox->append($event, $correlationId);
            }

            $this->transaction->commit();
        } catch (\Throwable $e) {
            $this->transaction->rollBack();
            throw $e;
        }
    }
}
