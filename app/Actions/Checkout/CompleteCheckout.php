<?php

namespace App\Actions\Checkout;

use App\Actions\Order\CreateOrder;
use App\Enums\CheckoutStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\CheckoutAttempt;
use App\Payments\PaymentException;
use App\Payments\PaymentGateway;
use App\Payments\PaymentResult;
use Illuminate\Support\Facades\Log;

/**
 * Ödeme dönüşünü işler. Aynı dönüş birden çok kez gelse de tek sipariş oluşur.
 */
class CompleteCheckout
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly CreateOrder $createOrder,
    ) {}

    /**
     * @throws PaymentException sağlayıcıya ulaşılamazsa; deneme beklemede kalır ve sonra yeniden sorulur
     */
    public function handle(CheckoutAttempt $attempt): void
    {
        if ($attempt->status === CheckoutStatus::Pending) {
            $this->finish($attempt, $this->gateway->result($attempt));
        }
    }

    public function finish(CheckoutAttempt $attempt, PaymentResult $payment): void
    {
        if (! $payment->successful) {
            $attempt->finishAs(CheckoutStatus::Failed, $payment->error);

            return;
        }

        if ($payment->amount < $attempt->totalInKurus()) {
            $this->refund($attempt, $payment, 'Ödenen tutar sipariş tutarıyla eşleşmedi.');

            return;
        }

        try {
            $this->createOrder->handle($attempt, $payment);
        } catch (InsufficientStockException $exception) {
            $this->refund($attempt, $payment, $exception->getMessage());
        }

        $attempt->refresh();
    }

    private function refund(CheckoutAttempt $attempt, PaymentResult $payment, string $reason): void
    {
        // Yalnızca denemeyi kapatan istek iade eder; aynı ödeme iki kez iade edilmez.
        if (! $attempt->finishAs(CheckoutStatus::Refunded, $reason)) {
            return;
        }

        if (! $this->gateway->refund($attempt, $payment)) {
            $attempt->forceFill(['status' => CheckoutStatus::RefundFailed])->save();

            Log::critical('Ödeme iade edilemedi, elle iade gerekiyor.', [
                'checkout_attempt_id' => $attempt->id,
                'transaction_id' => $payment->transactionId,
            ]);
        }
    }
}
