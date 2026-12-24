<?php

namespace App\Services\Reports;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Admin panelindeki satış rakamları. Ciro, ödenmiş siparişlerin toplamıdır.
 */
class SalesReport
{
    public function totalRevenue(): string
    {
        return $this->money($this->paidOrders()->sum('total'));
    }

    public function revenueOn(CarbonInterface $day): string
    {
        return $this->money($this->paidOrders()->whereDate('created_at', $day)->sum('total'));
    }

    public function orderCountOn(CarbonInterface $day): int
    {
        return $this->paidOrders()->whereDate('created_at', $day)->count();
    }

    /**
     * Ödenmiş siparişlerden iptal ve iade nedeniyle geri ödenen tutar.
     */
    public function refundedTotal(): string
    {
        return $this->money(Payment::query()->where('status', PaymentStatus::Paid)->sum('refunded_amount'));
    }

    /**
     * Son günlerin cirosu; satış olmayan günler sıfırdır.
     *
     * @return Collection<string, float> tarih => ciro
     */
    public function dailyRevenue(int $days = 30): Collection
    {
        $from = now()->subDays($days - 1)->startOfDay();

        $totals = $this->paidOrders()
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, SUM(total) as revenue')
            ->groupBy('day')
            ->pluck('revenue', 'day');

        return collect(range(0, $days - 1))
            ->map(fn (int $offset): string => $from->copy()->addDays($offset)->toDateString())
            ->mapWithKeys(fn (string $day): array => [$day => (float) ($totals[$day] ?? 0)]);
    }

    /**
     * @return Builder<Order>
     */
    private function paidOrders(): Builder
    {
        return Order::query()->where('payment_status', PaymentStatus::Paid);
    }

    private function money(mixed $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }
}
