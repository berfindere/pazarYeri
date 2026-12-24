<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @mixin Product
 */
class ProductDetailResource extends ProductResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'category' => ['name' => $this->category->name, 'slug' => $this->category->slug],
            'seller' => ['name' => $this->seller->store_name, 'slug' => $this->seller->slug],
            'images' => $this->getMedia('images')->map(fn (Media $image): string => $image->getFullUrl())->values(),
            'variants' => $this->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'color' => $variant->color,
                'size' => $variant->size,
                'price' => $variant->currentPrice(),
                'original_price' => $variant->discount_price === null ? null : $variant->price,
                'stock' => $variant->stock,
            ])->values(),
        ];
    }
}
