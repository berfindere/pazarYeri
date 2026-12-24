<?php

namespace App\Filament\Resources\Banners;

use App\Filament\Resources\Banners\Pages\ManageBanners;
use App\Models\Banner;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static ?string $slug = 'bannerlar';

    protected static ?string $modelLabel = 'banner';

    protected static ?string $pluralModelLabel = 'bannerlar';

    protected static ?string $recordTitleAttribute = 'title';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Vitrin';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Başlık')->required()->maxLength(255),
            TextInput::make('url')->label('Bağlantı')->maxLength(255)->startsWith(['/', 'https://'])->placeholder('/kategori/giyim'),
            FileUpload::make('image')->label('Görsel')->required()->image()->disk('public')->directory('banners')->visibility('public')->maxSize(2048)->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->helperText('Önerilen boyut 1600 x 480. En fazla 2 MB.'),
            TextInput::make('sort')->label('Sıra')->integer()->required()->minValue(0)->default(0),
            Toggle::make('is_active')->label('Yayında')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->label('Görsel')->disk('public'),
                TextColumn::make('title')->label('Başlık')->searchable(),
                TextColumn::make('url')->label('Bağlantı')->placeholder('Yok'),
                TextColumn::make('sort')->label('Sıra')->sortable(),
                ToggleColumn::make('is_active')->label('Yayında'),
            ])
            ->defaultSort('sort')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => ManageBanners::route('/')];
    }
}
