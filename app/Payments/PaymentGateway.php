<?php

namespace App\Payments;

use App\Models\CheckoutAttempt;

interface PaymentGateway
{
    public function name(): string;

    /**
     * Ödeme sayfası oluşturur.
     *
     * @throws PaymentException sağlayıcıya ulaşılamazsa veya istek reddedilirse
     */
    public function start(CheckoutAttempt $attempt, string $callbackUrl, string $ip): PaymentSession;

    /**
     * Ödemenin sonucunu sağlayıcıdan sorar; tarayıcıdan gelen bilgiye güvenilmez.
     *
     * @throws PaymentException sağlayıcıya ulaşılamazsa
     */
    public function result(CheckoutAttempt $attempt): PaymentResult;

    /**
     * Ödemenin tamamını iade eder.
     */
    public function refund(CheckoutAttempt $attempt, PaymentResult $payment): bool;
}
