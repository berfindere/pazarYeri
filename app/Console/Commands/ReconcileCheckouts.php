<?php

namespace App\Console\Commands;

use App\Actions\Checkout\CompleteCheckout;
use App\Enums\CheckoutStatus;
use App\Models\CheckoutAttempt;
use App\Payments\PaymentException;
use App\Payments\PaymentGateway;
use Illuminate\Console\Command;

/**
 * Müşteri ödedikten sonra tarayıcıyı kapatırsa dönüş isteği gelmez. Bu komut
 * bekleyen ödemeleri sağlayıcıdan sorup siparişe çevirir.
 */
class ReconcileCheckouts extends Command
{
    protected $signature = 'checkout:reconcile';

    protected $description = 'Yarım kalan ödemeleri kontrol eder';

    public function handle(PaymentGateway $gateway, CompleteCheckout $completeCheckout): int
    {
        CheckoutAttempt::query()
            ->where('status', CheckoutStatus::Pending)
            ->where('provider', $gateway->name())
            ->whereNotNull('provider_token')
            ->where('created_at', '<', now()->subMinutes(5))
            ->eachById(function (CheckoutAttempt $attempt) use ($gateway, $completeCheckout): void {
                try {
                    $payment = $gateway->result($attempt);
                } catch (PaymentException $exception) {
                    report($exception);

                    return;
                }

                // Müşteri hâlâ kart bilgisi giriyor olabilir; bir saat dolmadan başarısız sayılmaz.
                if ($payment->successful || $attempt->created_at?->lt(now()->subHour())) {
                    $completeCheckout->finish($attempt, $payment);
                }
            });

        return self::SUCCESS;
    }
}
