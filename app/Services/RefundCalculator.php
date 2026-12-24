<?php

namespace App\Services;

/**
 * İade edilecek tutar: kupon indirimi, iade edilen ürünlerin payı kadar düşülür.
 */
class RefundCalculator
{
    /**
     * Tüm tutarlar kuruştur.
     *
     * @param  int  $amount  iade edilen ürünlerin tutarı
     * @param  int  $subtotal  siparişin ara toplamı
     * @param  int  $discount  siparişe uygulanan kupon indirimi
     */
    public function calculate(int $amount, int $subtotal, int $discount): int
    {
        if ($subtotal === 0) {
            return 0;
        }

        return $amount - (int) round($discount * $amount / $subtotal);
    }
}
