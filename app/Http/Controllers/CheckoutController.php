<?php

namespace App\Http\Controllers;

use App\Actions\Checkout\CompleteCheckout;
use App\Enums\CheckoutStatus;
use App\Models\CheckoutAttempt;
use App\Payments\PaymentException;
use App\Payments\SimulatorGateway;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CheckoutController extends Controller
{
    /**
     * iyzico, ödeme bitince müşterinin tarayıcısını buraya POST ile gönderir.
     * Siteler arası istekte oturum çerezi gelmediği için rota oturumsuzdur;
     * ödeme jetondan bulunur ve sonucu iyzico'ya sorulur.
     */
    public function callback(Request $request, CompleteCheckout $completeCheckout): RedirectResponse
    {
        $attempt = CheckoutAttempt::query()
            ->where('provider_token', $request->string('token')->toString())
            ->firstOrFail();

        try {
            $completeCheckout->handle($attempt);
        } catch (PaymentException $exception) {
            report($exception);
        }

        return redirect()->route('checkout.result', $attempt);
    }

    public function result(CheckoutAttempt $attempt): View|RedirectResponse
    {
        Gate::authorize('view', $attempt);

        if ($attempt->status === CheckoutStatus::Completed && $attempt->order !== null) {
            return redirect()->route('account.orders.show', $attempt->order)->with('order-placed', true);
        }

        return view('checkout.result', ['attempt' => $attempt]);
    }

    public function simulator(string $token): View
    {
        return view('checkout.simulator', [
            'attempt' => CheckoutAttempt::query()->where('provider_token', $token)->firstOrFail(),
        ]);
    }

    /**
     * Seçilen sonucu kaydedip gerçek ödeme kuruluşu gibi dönüş adresine POST eder.
     */
    public function simulate(Request $request, string $token): RedirectResponse
    {
        SimulatorGateway::decide($token, $request->boolean('approved'));

        return redirect()->route('checkout.callback', status: 307);
    }
}
