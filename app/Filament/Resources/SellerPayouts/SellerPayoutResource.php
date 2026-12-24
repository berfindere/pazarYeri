<?php

namespace App\Filament\Resources\SellerPayouts;

use App\Filament\Resources\SellerPayouts\Pages\ManageSellerPayouts;
use App\Models\SellerPayout;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SellerPayoutResource extends Resource
{
    protected static ?string $model = SellerPayout::class;

    protected static ?string $slug = 'hakedisler';

    protected static ?string $modelLabel = 'hakediş';

    protected static ?string $pluralModelLabel = 'hakedişler';

    protected static ?string $recordTitleAttribute = 'period';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Satış';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('period')->label('Ay')->sortable(),
                TextColumn::make('seller.store_name')->label('Satıcı')->searchable(),
                TextColumn::make('gross')->label('Satış')->numeric(2)->suffix(' TL')->sortable(),
                TextColumn::make('commission')->label('Komisyon')->numeric(2)->suffix(' TL')->sortable(),
                TextColumn::make('net')->label('Ödenecek')->numeric(2)->suffix(' TL')->sortable(),
                TextColumn::make('paid_at')->label('Ödendi')->date('d.m.Y')->placeholder('Ödeme bekliyor'),
            ])
            ->defaultSort('period', 'desc')
            ->recordActions([
                Action::make('markAsPaid')->label('Ödendi işaretle')->icon(Heroicon::OutlinedCheck)
                    ->requiresConfirmation()
                    ->authorize('update')
                    ->visible(fn (SellerPayout $record): bool => $record->paid_at === null)
                    ->action(fn (SellerPayout $record) => $record->update(['paid_at' => now()])),
            ]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => ManageSellerPayouts::route('/')];
    }
}
