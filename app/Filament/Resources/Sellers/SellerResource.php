<?php

namespace App\Filament\Resources\Sellers;

use App\Actions\Seller\ReviewSellerApplication;
use App\Enums\SellerStatus;
use App\Filament\Resources\Sellers\Pages\ManageSellers;
use App\Models\Seller;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SellerResource extends Resource
{
    protected static ?string $model = Seller::class;

    protected static ?string $slug = 'saticilar';

    protected static ?string $modelLabel = 'satıcı';

    protected static ?string $pluralModelLabel = 'satıcılar';

    protected static ?string $recordTitleAttribute = 'store_name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Kullanıcılar';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('store_name')->label('Mağaza adı')->required()->maxLength(100),
            TextInput::make('commission_rate')->label('Özel komisyon oranı (%)')->numeric()->minValue(0)->maxValue(100)->step(0.01)->helperText('Boşsa ürünün kategorisindeki oran geçerlidir.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('store_name')->label('Mağaza')->searchable()->sortable(),
                TextColumn::make('user.name')->label('Başvuran')->description(fn (Seller $record): string => $record->user->email)->searchable(),
                TextColumn::make('tax_number')->label('Vergi no'),
                TextColumn::make('commission_rate')->label('Özel komisyon')->prefix('%')->placeholder('Kategoriye göre'),
                TextColumn::make('products_count')->label('Ürün')->counts('products'),
                TextColumn::make('status')->label('Durum')->badge()->formatStateUsing(fn (SellerStatus $state): string => $state->label())
                    ->color(fn (SellerStatus $state): string => match ($state) {
                        SellerStatus::Approved => 'success', SellerStatus::Rejected => 'danger', default => 'warning'
                    }),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Durum')->options(collect(SellerStatus::cases())->mapWithKeys(fn (SellerStatus $status): array => [$status->value => $status->label()])->all()),
            ])
            ->recordActions([
                Action::make('approve')->label('Onayla')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->requiresConfirmation()
                    ->authorize('review')
                    ->visible(fn (Seller $record): bool => $record->status !== SellerStatus::Approved)
                    ->action(fn (Seller $record, ReviewSellerApplication $review) => $review->handle($record, SellerStatus::Approved)),
                Action::make('reject')->label('Reddet')->icon(Heroicon::OutlinedXMark)->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Mağazanın ürünleri vitrinden kalkar. Satıcıya e-posta gider.')
                    ->authorize('review')
                    ->visible(fn (Seller $record): bool => $record->status !== SellerStatus::Rejected)
                    ->action(fn (Seller $record, ReviewSellerApplication $review) => $review->handle($record, SellerStatus::Rejected)),
                EditAction::make()->using(function (Seller $record, array $data): Seller {
                    $record->store_name = $data['store_name'];
                    $record->commission_rate = $data['commission_rate'];
                    $record->save();

                    return $record;
                }),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = Seller::query()->where('status', SellerStatus::Pending)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => ManageSellers::route('/')];
    }
}
