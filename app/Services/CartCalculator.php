<?php

namespace App\Services;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Support\Cart\CartLine;
use App\Support\Cart\CartTotals;
use App\Support\Money;

/**
 * Ara toplam, satıcı başına kargo, kupon indirimi ve genel toplam.
 */
class CartCalculator
{
    public function __construct(
        private readonly int $shippingFee,
        private readonly int $freeShippingFrom,
    ) {}

    /**
     * @param  iterable<CartLine>  $lines
     */
    public function calculate(iterable $lines, ?Coupon $coupon = null): CartTotals
    {
        $subtotals = [];

        foreach ($lines as $line) {
            $subtotals[$line->sellerId] = ($subtotals[$line->sellerId] ?? 0) + $line->total();
        }

        $shipping = array_map(
            fn (int $subtotal): int => $subtotal >= $this->freeShippingFrom ? 0 : $this->shippingFee,
            $subtotals,
        );

        return new CartTotals($subtotals, $shipping, $this->discount($coupon, array_sum($subtotals)));
    }

    /**
     * Kupon yalnızca ürünlere uygulanır, kargoyu düşürmez ve ürün tutarını aşamaz.
     */
    private function discount(?Coupon $coupon, int $subtotal): int
    {
        if ($coupon === null || $subtotal < Money::toKurus($coupon->min_total)) {
            return 0;
        }

        $discount = match ($coupon->type) {
            CouponType::Percent => (int) round($subtotal * (float) $coupon->value / 100),
            CouponType::Amount => Money::toKurus($coupon->value),
        };

        return min($discount, $subtotal);
    }
}
