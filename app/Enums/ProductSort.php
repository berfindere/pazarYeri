<?php

namespace App\Enums;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ürün listesi sıralamaları. Değerler adres çubuğunda görünür: ?sirala=fiyat-artan
 */
enum ProductSort: string
{
    case Newest = 'en-yeni';
    case PriceAsc = 'fiyat-artan';
    case PriceDesc = 'fiyat-azalan';
    case MostReviewed = 'cok-degerlendirilen';

    public function label(): string
    {
        return match ($this) {
            self::Newest => 'En yeni',
            self::PriceAsc => 'Fiyat: artan',
            self::PriceDesc => 'Fiyat: azalan',
            self::MostReviewed => 'En çok değerlendirilen',
        };
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function apply(Builder $query): void
    {
        // Ürünün fiyatı, en ucuz varyantının (varsa indirimli) fiyatıdır.
        $lowestPrice = ProductVariant::query()
            ->selectRaw('MIN(COALESCE(discount_price, price))')
            ->whereColumn('product_id', 'products.id');

        match ($this) {
            self::Newest => $query->latest('products.created_at'),
            self::PriceAsc => $query->orderBy($lowestPrice),
            self::PriceDesc => $query->orderByDesc($lowestPrice),
            self::MostReviewed => $query->orderByDesc('approved_reviews_count'),
        };

        // Eşitlikte sayfalar arasında ürün tekrarı olmasın.
        $query->orderByDesc('products.id');
    }
}
