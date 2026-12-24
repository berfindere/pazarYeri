<?php

namespace App\Providers\Filament;

use App\Filament\InitialsAvatarProvider;
use App\Filament\Widgets\SalesChart;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopProducts;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;

/**
 * Yönetim paneli. Ayrı giriş sayfası yoktur; sitenin girişi ve admin rolü kullanılır.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName(config('app.name'))
            ->colors(['primary' => Color::Teal])
            ->darkMode(false)
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->navigationGroups(['Satış', 'Katalog', 'Kullanıcılar', 'Vitrin'])
            ->navigationItems([
                NavigationItem::make('Siteye dön')->url(fn (): string => route('home'))->icon(Heroicon::OutlinedArrowUturnLeft)->sort(100),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->pages([Dashboard::class])
            ->widgets([StatsOverview::class, SalesChart::class, TopProducts::class])
            ->middleware(['web', DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->authMiddleware(['auth', 'verified', 'role:admin'], isPersistent: true);
    }
}
