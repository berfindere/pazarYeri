<?php

namespace App\Filament\Resources\Categories;

use App\Actions\Category\DeleteCategory;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $slug = 'kategoriler';

    protected static ?string $modelLabel = 'kategori';

    protected static ?string $pluralModelLabel = 'kategoriler';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Ad')->required()->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, Get $get, Set $set) => $get('slug') ?: $set('slug', Str::slug((string) $state))),
            TextInput::make('slug')->label('Adres (slug)')->alphaDash()->maxLength(255)->required()->unique()->helperText('Ad yazılınca kendiliğinden dolar.'),
            Select::make('parent_id')->label('Üst kategori')->placeholder('Yok (ana kategori)')
                ->options(fn (?Category $record): array => Category::query()->roots()->whereKeyNot($record?->id)->pluck('name', 'id')->all())
                // Kategori ağacı iki seviyelidir.
                ->disabled(fn (?Category $record): bool => $record?->children()->exists() === true)
                ->helperText(fn (?Category $record): ?string => $record?->children()->exists() === true ? 'Alt kategorileri olduğu için taşınamaz.' : null),
            TextInput::make('commission_rate')->label('Komisyon oranı (%)')->numeric()->required()->minValue(0)->maxValue(100)->step(0.01)->default(10),
            TextInput::make('sort')->label('Sıra')->integer()->required()->minValue(0)->maxValue(10000)->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Ad')->searchable()->sortable(),
                TextColumn::make('parent.name')->label('Üst kategori')->placeholder('Ana kategori')->sortable(),
                TextColumn::make('commission_rate')->label('Komisyon')->prefix('%')->sortable(),
                TextColumn::make('sort')->label('Sıra')->sortable(),
                TextColumn::make('products_count')->label('Ürün')->counts('products'),
            ])
            ->defaultSort('id')
            ->recordActions([
                EditAction::make(),
                // Ürünü veya alt kategorisi olan kategori silinmez; nedeni kullanıcıya gösterilir.
                DeleteAction::make()->using(function (Category $record, DeleteAction $action): bool {
                    try {
                        app(DeleteCategory::class)->handle($record);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title($exception->validator->errors()->first())->send();
                        $action->halt();
                    }

                    return true;
                }),
            ]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => ManageCategories::route('/')];
    }
}
