<?php

namespace App\Actions\Order;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\PaymentException;
use App\Payments\PaymentGateway;
use App\Payments\SimulatorGateway;
use App\Support\Money;

/**
 * Siparişin bir kısmını karta geri öder. Çağıran transaction içinde çalışır;
 * iade başarısızsa istisna atar ve o transaction'daki değişiklikler geri alınır.
 */
class RefundPayment
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    /**
     * @param  int  $amount  kuruş
     * @return int gerçekten iade edilen tutar (kuruş)
     *
     * @throws PaymentException sağlayıcı iadeyi kabul etmezse
     */
    public function handle(Order $order, int $amount): int
    {
        /** @var Payment|null $payment */
        $payment = $order->payments()->where('status', PaymentStatus::Paid)->lockForUpdate()->first();

        if ($payment === null) {
            return 0;
        }

        $refunded = Money::toKurus($payment->refunded_amount);

        // Yuvarlama farkı yüzünden tahsil edilenden fazlası iade edilmez.
        $amount = min($amount, Money::toKurus($payment->amount) - $refunded);

        if ($amount > 0 && ! $this->gatewayFor($payment)->refundPartially($payment, $amount)) {
            throw new PaymentException('Ödeme iade edilemedi. Lütfen biraz sonra tekrar deneyin.');
        }

        $payment->refunded_amount = Money::toDecimal($refunded + $amount);

        if (Money::toKurus($payment->refunded_amount) >= Money::toKurus($payment->amount)) {
            $payment->status = PaymentStatus::Refunded;
            $order->update(['payment_status' => PaymentStatus::Refunded]);
        }

        $payment->save();

        return $amount;
    }

    /**
     * Örnek siparişlerin ödemesi deneme ekranıyla oluşur; onların iadesi iyzico'ya sorulmaz.
     */
    private function gatewayFor(Payment $payment): PaymentGateway
    {
        return $payment->provider === 'simulator' ? new SimulatorGateway : $this->gateway;
    }
}
