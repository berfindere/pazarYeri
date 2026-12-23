<?php

namespace App\Enums;

enum CouponType: string
{
    case Percent = 'percent';
    case Amount = 'amount';

    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Yüzde',
            self::Amount => 'Tutar',
        };
    }
}
