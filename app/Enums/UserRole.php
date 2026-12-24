<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Seller = 'seller';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Yönetici',
            self::Seller => 'Satıcı',
            self::Customer => 'Müşteri',
        };
    }

    /**
     * Girişten sonra açılacak panelin rota adı.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'filament.admin.pages.dashboard',
            self::Seller => 'seller.dashboard',
            self::Customer => 'account.dashboard',
        };
    }
}
