<?php

namespace App\Actions\Payout;

use App\Models\Seller;
use App\Models\SellerPayout;
use App\Services\Reports\SellerEarnings;
use App\Support\Money;
use Carbon\CarbonInterface;

class GeneratePayouts
{
    public function __construct(private readonly SellerEarnings $earnings) {}

    /**
     * Bir ayın hakedişlerini oluşturur. Tekrar çalışırsa ödenmemiş hakedişi günceller, ödenmişe dokunmaz.
     *
     * @return int yazılan hakediş sayısı
     */
    public function handle(CarbonInterface $month): int
    {
        $written = 0;

        foreach (Seller::query()->cursor() as $seller) {
            $earnings = $this->earnings->forMonth($seller, $month);
            $payout = SellerPayout::query()->firstOrNew(['seller_id' => $seller->id, 'period' => $month->format('Y-m')]);

            if ($payout->paid_at !== null || ($earnings->gross === 0 && ! $payout->exists)) {
                continue;
            }

            $payout->fill([
                'gross' => Money::toDecimal($earnings->gross),
                'commission' => Money::toDecimal($earnings->commission),
                'net' => Money::toDecimal($earnings->net),
            ])->save();

            $written++;
        }

        return $written;
    }
}
