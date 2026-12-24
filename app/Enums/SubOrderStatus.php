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

    /**
     * Bu durumdan geçilebilecek durumlar. Burada olmayan her geçiş geçersizdir.
     *
     * @return array<int, self>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Pending => [self::Preparing, self::Cancelled],
            self::Preparing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Delivered => [self::Returned],
            self::Cancelled, self::Returned => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->nextStatuses(), true);
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Preparing, self::Shipped => 'blue',
            self::Delivered => 'green',
            self::Cancelled, self::Returned => 'zinc',
        };
    }
}
