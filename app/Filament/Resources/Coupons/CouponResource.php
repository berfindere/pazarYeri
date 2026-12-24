<?php

namespace App\Filament\Resources\Coupons;

use App\Enums\CouponType;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Coupons\Pages\ManageCoupons;
use App\Models\Coupon;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use UnitEnum;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static ?string $slug = 'kuponlar';

    protected static ?string $modelLabel = 'kupon';

    protected static ?string $pluralModelLabel = 'kuponlar';

    protected static ?string $recordTitleAttribute = 'code';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Satış';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kod')->required()->alphaDash()->maxLength(50)->unique()->dehydrateStateUsing(fn (string $state): string => Str::upper($state)),
            Select::make('type')->label('Tür')->options(collect(CouponType::cases())->mapWithKeys(fn (CouponType $case): array => [$case->value => $case->label()])->all())->required()->live(),
            TextInput::make('value')->label('İndirim')->numeric()->required()->minValue(0.01)
                ->maxValue(fn (Get $get): int => in_array($get('type'), [CouponType::Percent, CouponType::Percent->value], true) ? 100 : 99999999),
            TextInput::make('min_total')->label('En az sepet tutarı (TL)')->numeric()->required()->minValue(0)->default(0),
            DateTimePicker::make('starts_at')->label('Başlangıç')->seconds(false),
            DateTimePicker::make('ends_at')->label('Bitiş')->seconds(false)->after('starts_at'),
            TextInput::make('usage_limit')->label('Kullanım sınırı')->integer()->minValue(1)->helperText('Boşsa sınırsızdır.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kod')->searchable(),
                TextColumn::make('value')->label('İndirim')->formatStateUsing(fn (Coupon $record): string => $record->type === CouponType::Percent ? '%'.(float) $record->value : Number::format((float) $record->value, precision: 2, locale: 'tr').' TL'),
                TextColumn::make('ends_at')->label('Bitiş')->dateTime('d.m.Y H:i')->placeholder('Süresiz')->sortable(),
                TextColumn::make('paid_orders_count')->label('Kullanım')->state(fn (Coupon $record): string => $record->paid_orders_count.' / '.($record->usage_limit ?? '∞')),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['orders as paid_orders_count' => fn (Builder $orders) => $orders->where('payment_status', PaymentStatus::Paid)]))
            ->defaultSort('id', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => ManageCoupons::route('/')];
    }
}
