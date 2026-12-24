<?php

namespace App\Filament\Widgets;

use App\Services\Reports\SalesReport;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class SalesChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Son 30 günün satışları (TL)';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $revenue = app(SalesReport::class)->dailyRevenue(30);

        return [
            'datasets' => [['label' => 'Ciro', 'data' => $revenue->values()->all(), 'fill' => true, 'tension' => 0.2]],
            'labels' => $revenue->keys()->map(fn (string $day): string => CarbonImmutable::parse($day)->translatedFormat('j M'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true]]];
    }
}
