<?php

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $price
 * @property string|null $discount_price
 */
#[Fillable(['product_id', 'sku', 'color', 'size', 'price', 'discount_price', 'stock'])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'stock' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Müşterinin ödeyeceği fiyat: varsa indirimli fiyat.
     */
    public function currentPrice(): string
    {
        return $this->discount_price ?? $this->price;
    }

    /**
     * Örnek: "Siyah / M". Rengi ve bedeni yoksa boştur.
     */
    public function label(): string
    {
        return collect([$this->color, $this->size])->filter()->join(' / ');
    }
}
