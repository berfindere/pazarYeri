<?php

namespace App\Services;

/**
 * Platformun satıştan aldığı pay. Kupon indirimi platforma aittir, bu yüzden
 * komisyon ürünün indirimsiz satış tutarından hesaplanır.
 */
class CommissionCalculator
{
    /**
     * @param  int  $amount  satır tutarı (kuruş)
     * @param  string|float  $rate  yüzde, ör. 12.50
     */
    public function calculate(int $amount, string|float $rate): int
    {
        return (int) round($amount * (float) $rate / 100);
    }
}
