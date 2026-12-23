<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Support\Money;
use Illuminate\Support\Number;

class CouponValidator
{
    /**
     * Kupon kullanılamıyorsa müşteriye gösterilecek nedeni, kullanılabiliyorsa null döndürür.
     *
     * @param  int  $subtotal  sepet ara toplamı (kuruş)
     */
    public function rejectionReason(Coupon $coupon, int $subtotal): ?string
    {
        return match (true) {
            $coupon->starts_at?->isFuture() === true => 'Bu kupon henüz başlamadı.',
            $coupon->ends_at?->isPast() === true => 'Bu kuponun süresi dolmuş.',
            $this->isUsedUp($coupon) => 'Bu kuponun kullanım sınırı dolmuş.',
            $subtotal < Money::toKurus($coupon->min_total) => 'Bu kupon en az '.Number::format((float) $coupon->min_total, precision: 2, locale: 'tr').' TL tutarındaki sepetlerde geçerli.',
            default => null,
        };
    }

    private function isUsedUp(Coupon $coupon): bool
    {
        return $coupon->usage_limit !== null
            && $coupon->orders()->where('payment_status', PaymentStatus::Paid)->count() >= $coupon->usage_limit;
    }
}
