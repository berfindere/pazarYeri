<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Reports\SalesReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $report = app(SalesReport::class);

        return [
            Stat::make('Bugünkü ciro', $this->money($report->revenueOn(now()))),
            Stat::make('Bugünkü sipariş', (string) $report->orderCountOn(now())),
            Stat::make('Bugünkü yeni üye', (string) User::role(UserRole::Customer)->whereDate('created_at', today())->count()),
            Stat::make('Toplam ciro', $this->money($report->totalRevenue()))
                ->description('Ödenmiş siparişler. Kısmi iadeler: '.$this->money($report->refundedTotal())),
        ];
    }

    private function money(string $amount): string
    {
        return Number::format((float) $amount, precision: 2, locale: 'tr').' TL';
    }
}
