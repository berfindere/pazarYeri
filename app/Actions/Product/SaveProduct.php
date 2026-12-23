<?php

namespace App\Actions\Product;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaveProduct
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array<string, mixed>>  $variants
     * @param  array<int, UploadedFile>  $images
     */
    public function handle(Seller $seller, ?Product $product, array $attributes, array $variants, array $images = []): Product
    {
        $product = DB::transaction(function () use ($seller, $product, $attributes, $variants): Product {
            // Adres (slug) ilk kayıtta belirlenir; ad değişse de paylaşılmış bağlantılar bozulmaz.
            $product ??= new Product(['seller_id' => $seller->id, 'slug' => $this->uniqueSlug($attributes['name'])]);
            $product->fill($attributes)->save();

            $this->syncVariants($product, $variants);

            return $product;
        });

        foreach ($images as $image) {
            $product->addMedia($image)->toMediaCollection('images');
        }

        return $product;
    }

    /**
     * @param  array<int, array<string, mixed>>  $variants
     */
    private function syncVariants(Product $product, array $variants): void
    {
        $product->variants()->whereNotIn('id', array_filter(array_column($variants, 'id')))->delete();

        foreach ($variants as $data) {
            /** @var ProductVariant $variant */
            $variant = $product->variants()->findOrNew($data['id'] ?? null);

            $variant->fill([
                'color' => $data['color'] ?: null,
                'size' => $data['size'] ?: null,
                'price' => $data['price'],
                'discount_price' => $data['discount_price'] ?: null,
                'stock' => $data['stock'],
            ]);

            if (! $variant->exists) {
                $variant->sku = 'PY-'.Str::upper((string) Str::ulid());
            }

            $variant->save();
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'urun';
        $slug = $base;

        for ($number = 2; Product::withTrashed()->where('slug', $slug)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }
}
