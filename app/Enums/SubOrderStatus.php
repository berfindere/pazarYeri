<?php

namespace App\Enums;

enum SubOrderStatus: string
{
    case Pending = 'pending';
    case Preparing = 'preparing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Onay bekliyor',
            self::Preparing => 'Hazırlanıyor',
            self::Shipped => 'Kargoya verildi',
            self::Delivered => 'Teslim edildi',
            self::Cancelled => 'İptal',
            self::Returned => 'İade',
        };
    }
}
