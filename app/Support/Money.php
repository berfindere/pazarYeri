<?php

namespace App\Support;

/**
 * Hesaplar kuruş cinsinden tam sayıyla yapılır; böylece ondalık yuvarlama hatası oluşmaz.
 */
final class Money
{
    public static function toKurus(string|int|float $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public static function toDecimal(int $kurus): string
    {
        return number_format($kurus / 100, 2, '.', '');
    }
}
