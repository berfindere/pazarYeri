<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;

/**
 * Adres çubuğundan gelen ürün filtreleri. Geçersiz değerler yok sayılır.
 */
final readonly class ProductFilters
{
    public ?float $min;

    public ?float $max;

    public ?int $rating;

    public function __construct(
        public string $category = '',
        public string $brand = '',
        string $min = '',
        string $max = '',
        public string $color = '',
        public string $size = '',
        string $rating = '',
    ) {
        $this->min = is_numeric($min) ? (float) $min : null;
        $this->max = is_numeric($max) ? (float) $max : null;
        $this->rating = in_array($rating, ['1', '2', '3', '4', '5'], true) ? (int) $rating : null;
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function apply(Builder $query): void
    {
        $query
            ->when($this->category !== '', fn (Builder $q) => $q->whereIn('category_id', Category::query()
                ->select('id')
                ->where('slug', $this->category)
                ->orWhereIn('parent_id', Category::query()->select('id')->where('slug', $this->category))))
            ->when($this->brand !== '', fn (Builder $q) => $q->whereRelation('brand', 'slug', $this->brand))
            ->when($this->hasVariantFilter(), fn (Builder $q) => $q->whereHas('variants', $this->matchVariant(...)))
            ->when($this->rating !== null, fn (Builder $q) => $q->whereIn('products.id', Review::query()
                ->select('product_id')
                ->where('is_approved', true)
                ->groupBy('product_id')
                ->havingRaw('AVG(rating) >= ?', [$this->rating])));
    }

    private function hasVariantFilter(): bool
    {
        return $this->min !== null || $this->max !== null || $this->color !== '' || $this->size !== '';
    }

    /**
     * Renk, beden ve fiyat aynı varyantta birlikte sağlanmalıdır.
     *
     * @param  Builder<ProductVariant>  $query
     */
    private function matchVariant(Builder $query): void
    {
        $query
            ->when($this->color !== '', fn (Builder $q) => $q->where('color', $this->color))
            ->when($this->size !== '', fn (Builder $q) => $q->where('size', $this->size))
            ->when($this->min !== null, fn (Builder $q) => $this->whereCurrentPrice($q, '>=', (float) $this->min))
            ->when($this->max !== null, fn (Builder $q) => $this->whereCurrentPrice($q, '<=', (float) $this->max));
    }

    /**
     * İndirim varsa indirimli fiyat, yoksa normal fiyat karşılaştırılır.
     *
     * @param  Builder<ProductVariant>  $query
     * @return Builder<ProductVariant>
     */
    private function whereCurrentPrice(Builder $query, string $operator, float $amount): Builder
    {
        return $query->where(fn (Builder $price) => $price
            ->where('discount_price', $operator, $amount)
            ->orWhere(fn (Builder $regular) => $regular->whereNull('discount_price')->where('price', $operator, $amount)));
    }
}
