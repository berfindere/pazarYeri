<?php

namespace App\Services\Reports;

use App\Enums\ReturnStatus;
use App\Enums\SubOrderStatus;
use App\Models\OrderItem;
use App\Models\Seller;
use App\Support\Earnings;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kazanç, teslim edilen ürünlerden oluşur; iadesi onaylanan ürünler ve
 * komisyonları düşülür. Kupon indirimini platform karşılar.
 */
class SellerEarnings
{
    public function total(Seller $seller): Earnings
    {
        return $this->calculate($this->deliveredItems($seller));
    }

    public function forMonth(Seller $seller, CarbonInterface $month): Earnings
    {
        return $this->calculate($this->deliveredItems($seller)->whereHas('subOrder', fn (Builder $subOrder) => $subOrder
            ->whereBetween('delivered_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])));
    }

    /**
     * @return Builder<OrderItem>
     */
    private function deliveredItems(Seller $seller): Builder
    {
        return OrderItem::query()
            ->whereHas('subOrder', fn (Builder $subOrder) => $subOrder
                ->where('seller_id', $seller->id)
                ->whereIn('status', [SubOrderStatus::Delivered, SubOrderStatus::Returned]))
            ->whereDoesntHave('returnRequest', fn (Builder $request) => $request->where('status', ReturnStatus::Approved));
    }

    /**
     * @param  Builder<OrderItem>  $items
     */
    private function calculate(Builder $items): Earnings
    {
        $sums = $items->toBase()->selectRaw('COALESCE(SUM(price * quantity), 0) as gross, COALESCE(SUM(commission_amount), 0) as commission')->first();

        return new Earnings(Money::toKurus($sums->gross ?? 0), Money::toKurus($sums->commission ?? 0));
    }
}
