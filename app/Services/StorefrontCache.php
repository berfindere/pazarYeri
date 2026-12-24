<?php

namespace App\Services;

use App\Enums\ProductSort;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Ana sayfa blokları ve kategori ağacı önbelleği. İlgili kayıtlar değişince
 * temizlenir (bkz. AppServiceProvider).
 *
 * Yalnızca dizi saklanır. Ürünlerin kendisi değil sırası (id) tutulur; fiyat ve
 * stok her zaman veritabanından gelir.
 */
class StorefrontCache
{
    private const TREE = 'storefront:category-tree';

    private const HOME = 'storefront:home';

    private const PRODUCTS_PER_BLOCK = 8;

    /**
     * Önbellekten okunanlar; istek boyunca bir kez ve tek sorguyla okunur.
     *
     * @var array<string, array<string|int, mixed>|null>|null
     */
    private ?array $entries = null;

    /**
     * @return Collection<int, Category> alt kategorileri yüklenmiş ana kategoriler
     */
    public function categoryTree(): Collection
    {
        $rows = $this->remember(self::TREE, null, fn (): array => Category::query()->orderBy('sort')->orderBy('name')->get()
            ->map(fn (Category $category): array => $category->getAttributes())->all());

        $children = Category::hydrate($rows)->groupBy('parent_id');

        return Category::hydrate(array_values(array_filter($rows, fn (array $row): bool => $row['parent_id'] === null)))
            ->each(fn (Category $category) => $category->setRelation('children', $children->get($category->id, new Collection)));
    }

    /**
     * @return array{banners: Collection<int, Banner>, bestSellers: Collection<int, Product>, newArrivals: Collection<int, Product>}
     */
    public function home(): array
    {
        // Çok satanlar her siparişte değişebildiği için süre kısadır.
        $home = $this->remember(self::HOME, 600, fn (): array => [
            'banners' => Banner::query()->where('is_active', true)->orderBy('sort')->get()->map(fn (Banner $banner): array => $banner->getAttributes())->all(),
            'bestSellers' => Product::query()->visible()->bestSelling()->limit(self::PRODUCTS_PER_BLOCK)->pluck('products.id')->all(),
            'newArrivals' => Product::query()->visible()->tap(ProductSort::Newest->apply(...))->limit(self::PRODUCTS_PER_BLOCK)->pluck('products.id')->all(),
        ]);

        // İki blok tek sorguyla yüklenir.
        $products = Product::query()->visible()->forListing()->findMany([...$home['bestSellers'], ...$home['newArrivals']]);

        return [
            'banners' => Banner::hydrate($home['banners']),
            'bestSellers' => $this->inOrder($products, $home['bestSellers']),
            'newArrivals' => $this->inOrder($products, $home['newArrivals']),
        ];
    }

    public function forgetCategoryTree(): void
    {
        $this->entries = null;

        Cache::forget(self::TREE);
    }

    public function forgetHome(): void
    {
        $this->entries = null;

        Cache::forget(self::HOME);
    }

    /**
     * @template TValue of array
     *
     * @param  callable(): TValue  $callback
     * @return TValue
     */
    private function remember(string $key, ?int $seconds, callable $callback): array
    {
        $this->entries ??= Cache::many([self::TREE, self::HOME]);

        if (! isset($this->entries[$key])) {
            Cache::put($key, $this->entries[$key] = $callback(), $seconds);
        }

        return $this->entries[$key];
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  array<int, int>  $ids
     * @return Collection<int, Product>
     */
    private function inOrder(Collection $products, array $ids): Collection
    {
        return $products->only($ids)->sortBy(fn (Product $product): int|false => array_search($product->id, $ids, true))->values();
    }
}
