<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $variant = $this->cheapestVariant();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'brand' => $this->brand?->name,
            'price' => $variant?->currentPrice(),
            'original_price' => $variant?->discount_price === null ? null : $variant->price,
            'in_stock' => $this->isInStock(),
            'rating' => $this->approved_reviews_avg === null ? null : round((float) $this->approved_reviews_avg, 1),
            'review_count' => $this->approved_reviews_count,
            'image' => $this->thumbUrl(),
        ];
    }
}
