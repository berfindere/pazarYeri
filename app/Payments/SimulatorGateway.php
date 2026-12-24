<?php

namespace App\Payments;

use App\Models\CheckoutAttempt;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * iyzico anahtarı olmadan ödeme akışını denemek için. Para çekmez, canlı ortamda kullanılamaz.
 */
class SimulatorGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'simulator';
    }

    public function start(CheckoutAttempt $attempt, string $callbackUrl, string $ip): PaymentSession
    {
        $token = Str::random(40);

        return new PaymentSession($token, route('checkout.simulator', $token));
    }

    public function result(CheckoutAttempt $attempt): PaymentResult
    {
        return match (Cache::get(self::cacheKey((string) $attempt->provider_token))) {
            true => new PaymentResult(true, 'SIM-'.$attempt->id, $attempt->totalInKurus(), raw: ['simulator' => true]),
            false => new PaymentResult(false, error: 'Kart limiti yetersiz.'),
            default => new PaymentResult(false, error: 'Ödeme tamamlanmadı.'),
        };
    }

    public function refund(CheckoutAttempt $attempt, PaymentResult $payment): bool
    {
        return true;
    }

    public function refundPartially(Payment $payment, int $amount): bool
    {
        return true;
    }

    public static function decide(string $token, bool $approved): void
    {
        Cache::put(self::cacheKey($token), $approved, now()->addDay());
    }

    private static function cacheKey(string $token): string
    {
        return "payment-simulator:{$token}";
    }
}
