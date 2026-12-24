<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static ?string $slug = 'yorumlar';

    protected static ?string $modelLabel = 'yorum';

    protected static ?string $pluralModelLabel = 'yorumlar';

    protected static ?string $recordTitleAttribute = 'id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')->label('Ürün')->searchable()->placeholder('Silinmiş ürün')->wrap(),
                TextColumn::make('user.name')->label('Yazan'),
                TextColumn::make('rating')->label('Puan')->suffix(' / 5')->sortable(),
                TextColumn::make('comment')->label('Yorum')->placeholder('Yorum yazılmamış')->wrap(),
                IconColumn::make('is_approved')->label('Yayında')->boolean(),
                TextColumn::make('created_at')->label('Tarih')->dateTime('d.m.Y H:i')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('is_approved')->label('Yayın durumu')->trueLabel('Yayında')->falseLabel('Onay bekliyor'),
            ])
            ->recordActions([
                Action::make('approve')->label('Yayınla')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->authorize('update')
                    ->visible(fn (Review $record): bool => ! $record->is_approved)
                    ->action(function (Review $record): void {
                        $record->is_approved = true;
                        $record->save();
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = Review::query()->where('is_approved', false)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => ManageReviews::route('/')];
    }
}
