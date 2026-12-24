<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ProductSearch;
use App\Services\StorefrontCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Performans ölçümü için ürün sayısını 1.000'e tamamlar. Normal kurulumda çalışmaz:
 *
 *   php artisan db:seed --class=PerformanceSeeder
 */
class PerformanceSeeder extends Seeder
{
    private const TARGET = 1000;

    public function run(StorefrontCache $cache, ProductSearch $search): void
    {
        $templates = Product::query()->with('variants')->get()->all();
        $start = Product::withTrashed()->max('id') + 1;
        $missing = max(0, self::TARGET - count($templates));

        // Toplu ekleme: her ürün için ayrı sorgu ve olay çalıştırmaz.
        Collection::range($start, $start + $missing - 1)->take($missing)->chunk(200)->each(function (Collection $ids) use ($templates): void {
            $products = $ids->mapWithKeys(fn (int $id): array => [$id => $templates[$id % count($templates)]]);

            Product::query()->insert($products->map(fn (Product $template, int $id): array => [
                'id' => $id,
                'seller_id' => $template->seller_id,
                'category_id' => $template->category_id,
                'brand_id' => $template->brand_id,
                'name' => "{$template->name} {$id}",
                'slug' => "{$template->slug}-{$id}",
                'description' => $template->description,
                'status' => $template->status->value,
                'created_at' => now()->subMinutes($id),
                'updated_at' => now(),
            ])->values()->all());

            ProductVariant::query()->insert($products->flatMap(fn (Product $template, int $id): array => $template->variants
                ->map(fn (ProductVariant $variant): array => [
                    ...$variant->only(['color', 'size', 'price', 'discount_price', 'stock']),
                    'product_id' => $id,
                    'sku' => "{$variant->sku}-{$id}",
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all())->values()->all());
        });

        $cache->forgetHome();
        $search->forgetVocabulary();
    }
}
