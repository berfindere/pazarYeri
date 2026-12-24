<?php

namespace App\Filament\Resources\Orders;

use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\Pages\ManageOrders;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SubOrder;
use App\Services\Reports\OrderExporter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $slug = 'siparisler';

    protected static ?string $modelLabel = 'sipariş';

    protected static ?string $pluralModelLabel = 'siparişler';

    protected static ?string $recordTitleAttribute = 'order_number';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Satış';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')->label('Sipariş no')->searchable(),
                TextColumn::make('created_at')->label('Tarih')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('user.name')->label('Müşteri')->searchable()->placeholder('Silinmiş hesap'),
                TextColumn::make('sub_orders_count')->label('Satıcı sayısı')->counts('subOrders'),
                TextColumn::make('total')->label('Toplam')->numeric(2)->suffix(' TL')->sortable(),
                TextColumn::make('payment_status')->label('Ödeme')->badge()->formatStateUsing(fn (PaymentStatus $state): string => $state->label())
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Paid => 'success', PaymentStatus::Failed => 'danger', default => 'gray'
                    }),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'subOrders.seller', 'subOrders.items']))
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('payment_status')->label('Ödeme')->options(collect(PaymentStatus::cases())->mapWithKeys(fn (PaymentStatus $case): array => [$case->value => $case->label()])->all()),
            ])
            ->headerActions([
                self::exportAction('xlsx', 'Excel indir'),
                self::exportAction('csv', 'CSV indir'),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('order_number')->label('Sipariş no'),
            TextEntry::make('user.name')->label('Müşteri')->placeholder('Silinmiş hesap'),
            TextEntry::make('total')->label('Toplam')->numeric(2)->suffix(' TL'),
            TextEntry::make('discount')->label('Kupon indirimi')->numeric(2)->suffix(' TL'),
            TextEntry::make('address_line')->label('Teslimat adresi')->columnSpanFull()
                ->state(fn (Order $record): string => "{$record->address['full_address']}, {$record->address['district']} / {$record->address['city']}"),
            RepeatableEntry::make('subOrders')->label('Satıcılar')->columnSpanFull()->columns(2)->schema([
                TextEntry::make('seller.store_name')->label('Satıcı'),
                TextEntry::make('status')->label('Durum')->badge()->formatStateUsing(fn (SubOrder $record): string => $record->status->label()),
                TextEntry::make('subtotal')->label('Tutar')->numeric(2)->suffix(' TL'),
                TextEntry::make('commission_amount')->label('Komisyon')->numeric(2)->suffix(' TL'),
                TextEntry::make('products')->label('Ürünler')->columnSpanFull()->listWithLineBreaks()
                    ->state(fn (SubOrder $record): array => $record->items->map(fn (OrderItem $item): string => "{$item->product_name} x {$item->quantity}")->all()),
            ]),
        ]);
    }

    /**
     * Ekrandaki arama ve filtrelere uyan siparişleri indirir.
     *
     * @param  'xlsx'|'csv'  $format
     */
    private static function exportAction(string $format, string $label): Action
    {
        return Action::make("export-{$format}")
            ->label($label)
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->authorize('viewAny', Order::class)
            ->action(function (HasTable $livewire, OrderExporter $exporter) use ($format): BinaryFileResponse {
                $orders = Order::query()->whereKey($livewire->getFilteredTableQuery()?->pluck('orders.id') ?? []);

                return response()
                    ->download($exporter->export($orders, $format), 'siparisler-'.now()->format('Y-m-d').".{$format}")
                    ->deleteFileAfterSend();
            });
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return ['index' => ManageOrders::route('/')];
    }
}
