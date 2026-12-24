<?php

namespace Database\Seeders;

use App\Actions\Payout\GeneratePayouts;
use App\Models\SellerPayout;
use Illuminate\Database\Seeder;

/**
 * Geçen iki ayın hakedişleri; daha eski olan ödenmiştir.
 */
class PayoutSeeder extends Seeder
{
    public function run(GeneratePayouts $generatePayouts): void
    {
        $older = now()->subMonthsNoOverflow(2);

        $generatePayouts->handle($older);
        $generatePayouts->handle(now()->subMonthNoOverflow());

        SellerPayout::query()->where('period', $older->format('Y-m'))->update(['paid_at' => now()->subMonthNoOverflow()]);
    }
}
