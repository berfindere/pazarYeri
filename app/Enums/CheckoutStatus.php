<?php

namespace App\Enums;

enum CheckoutStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
    // Ödeme alındı ama ürün tükendiği için sipariş oluşmadı; tutar iade edildi.
    case Refunded = 'refunded';
    case RefundFailed = 'refund_failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ödeme bekleniyor',
            self::Completed => 'Tamamlandı',
            self::Failed => 'Ödeme başarısız',
            self::Refunded => 'İade edildi',
            self::RefundFailed => 'İade bekliyor',
        };
    }
}
