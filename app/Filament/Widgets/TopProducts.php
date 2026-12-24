<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TopProducts extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('En çok satan 10 ürün')
            ->query(Product::query()->bestSelling()->with('seller')->limit(10))
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label('Ürün'),
                TextColumn::make('seller.store_name')->label('Satıcı'),
                TextColumn::make('sold_quantity')->label('Satılan adet'),
            ]);
    }
}
