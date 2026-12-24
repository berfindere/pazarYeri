<?php

namespace App\Filament\Resources\Products;

use App\Enums\ProductStatus;
use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $slug = 'urunler';

    protected static ?string $modelLabel = 'ürün';

    protected static ?string $pluralModelLabel = 'ürünler';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Ad')->required()->maxLength(255),
            Select::make('category_id')->label('Kategori')->relationship('category', 'name')->searchable()->preload()->required(),
            Select::make('brand_id')->label('Marka')->relationship('brand', 'name')->searchable()->preload()->placeholder('Markasız'),
            Textarea::make('description')->label('Açıklama')->rows(4)->maxLength(5000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->label('')->state(fn (Product $record): string => $record->getFirstMediaUrl('images', 'thumb'))->square(),
                TextColumn::make('name')->label('Ad')->searchable()->sortable()->wrap(),
                TextColumn::make('seller.store_name')->label('Satıcı')->searchable(),
                TextColumn::make('category.name')->label('Kategori'),
                TextColumn::make('stock')->label('Stok')->state(fn (Product $record): int => (int) $record->variants->sum('stock')),
                ToggleColumn::make('is_active')->label('Satışta')
                    ->state(fn (Product $record): bool => $record->status === ProductStatus::Active)
                    ->updateStateUsing(fn (Product $record, bool $state) => $record->update(['status' => $state ? ProductStatus::Active : ProductStatus::Passive])),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['media', 'variants', 'seller', 'category']))
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('category_id')->label('Kategori')->relationship('category', 'name'),
                SelectFilter::make('seller_id')->label('Satıcı')->relationship('seller', 'store_name'),
            ])
            ->recordActions([
                Action::make('open')->label('Sitede aç')->icon(Heroicon::OutlinedEye)->url(fn (Product $record): string => route('products.show', $record))->openUrlInNewTab()->visible(fn (Product $record): bool => $record->isVisible()),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => ManageProducts::route('/')];
    }
}
