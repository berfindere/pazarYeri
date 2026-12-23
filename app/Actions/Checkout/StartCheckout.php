<?php

namespace App\Actions\Checkout;

use App\Enums\CheckoutStatus;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\CheckoutAttempt;
use App\Models\User;
use App\Payments\PaymentException;
use App\Payments\PaymentGateway;
use App\Payments\PaymentResult;
use App\Services\CartService;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-import-type CheckoutLine from CheckoutAttempt
 */
class StartCheckout
{
    public function __construct(
        private readonly CartService $cart,
        private readonly PaymentGateway $gateway,
        private readonly CompleteCheckout $completeCheckout,
    ) {}

    /**
     * Sepetin kopyasını alır ve ödeme sayfasını açar.
     *
     * @return string müşterinin yönlendirileceği adres
     *
     * @throws ValidationException sepet satın alınamıyorsa
     * @throws PaymentException ödeme sayfası açılamazsa
     */
    public function handle(User $user, Address $address, string $idempotencyKey, string $ip): string
    {
        $attempt = CheckoutAttempt::query()
            ->whereBelongsTo($user)
            ->where('idempotency_key', $idempotencyKey)
            ->first() ?? $this->createAttempt($user, $address, $idempotencyKey);

        if ($attempt->status !== CheckoutStatus::Pending) {
            return route('checkout.result', $attempt);
        }

        // Aynı form ikinci kez geldiyse açılmış ödeme sayfasına dönülür.
        if ($attempt->payment_url !== null) {
            return $attempt->payment_url;
        }

        // Kupon tutarın tamamını karşılıyorsa çekilecek para yoktur.
        if ($attempt->totalInKurus() === 0) {
            $this->completeCheckout->finish($attempt, new PaymentResult(true, "UCRETSIZ-{$attempt->id}"));

            return route('checkout.result', $attempt);
        }

        $session = $this->gateway->start($attempt, route('checkout.callback'), $ip);
        $attempt->forceFill(['provider_token' => $session->token, 'payment_url' => $session->url])->save();

        return $session->url;
    }

    private function createAttempt(User $user, Address $address, string $idempotencyKey): CheckoutAttempt
    {
        if ($this->cart->syncWithStock() !== []) {
            throw ValidationException::withMessages(['cart' => 'Bazı ürünlerin stoğu azaldığı için adedi düşürüldü. Lütfen tutarı kontrol edip tekrar deneyin.']);
        }

        $summary = $this->cart->summary();

        if ($summary->items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Sepetinizde satın alınabilir ürün yok.']);
        }

        if ($summary->couponError !== null) {
            throw ValidationException::withMessages(['cart' => $summary->couponError]);
        }

        return CheckoutAttempt::query()->createOrFirst(['idempotency_key' => $idempotencyKey], [
            'user_id' => $user->id,
            'coupon_id' => $summary->coupon?->id,
            'provider' => $this->gateway->name(),
            'address' => $address->only(['title', 'city', 'district', 'full_address']),
            'lines' => $summary->items->map(fn (CartItem $item): array => $this->line($item))->all(),
            'seller_shipping' => array_map(Money::toDecimal(...), $summary->totals->sellerShipping),
            'subtotal' => Money::toDecimal($summary->totals->subtotal),
            'discount' => Money::toDecimal($summary->totals->discount),
            'shipping' => Money::toDecimal($summary->totals->shipping),
            'total' => Money::toDecimal($summary->totals->total),
        ]);
    }

    /**
     * @return CheckoutLine
     */
    private function line(CartItem $item): array
    {
        $variant = $item->variant;
        $product = $variant->product;
        $label = $variant->label();

        return [
            'variant_id' => $variant->id,
            'seller_id' => $product->seller_id,
            'product_name' => $label === '' ? $product->name : "{$product->name} ({$label})",
            'category' => $product->category->name,
            'price' => $variant->currentPrice(),
            'quantity' => $item->quantity,
            // Satıcıya özel oran yoksa kategorinin oranı geçerlidir.
            'commission_rate' => (string) ($product->seller->commission_rate ?? $product->category->commission_rate),
        ];
    }
}
