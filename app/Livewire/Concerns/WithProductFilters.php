<?php

namespace App\Livewire\Concerns;

use App\Enums\ProductSort;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\ProductFilters;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Kategori, arama ve mağaza sayfalarının ortak ürün listesi. Filtreler adres
 * çubuğunda tutulur; bağlantı paylaşılınca aynı sonuçlar açılır.
 */
trait WithProductFilters
{
    use WithPagination;

    public const PER_PAGE = 24;

    #[Url(as: 'kategori', except: '')]
    public string $categorySlug = '';

    #[Url(as: 'marka', except: '')]
    public string $brand = '';

    #[Url(as: 'min', except: '')]
    public string $min = '';

    #[Url(as: 'max', except: '')]
    public string $max = '';

    #[Url(as: 'renk', except: '')]
    public string $color = '';

    #[Url(as: 'beden', except: '')]
    public string $size = '';

    #[Url(as: 'puan', except: '')]
    public string $rating = '';

    #[Url(as: 'sirala', except: '')]
    public string $sort = '';

    /**
     * Filtrelerden önceki ürün kümesi.
     *
     * @return Builder<Product>
     */
    abstract protected function baseQuery(): Builder;

    public function updatedWithProductFilters(): void
    {
        $this->resetPage('sayfa');
    }

    public function clearFilters(): void
    {
        $this->reset('categorySlug', 'brand', 'min', 'max', 'color', 'size', 'rating');
        $this->resetPage('sayfa');
    }

    public function hasActiveFilters(): bool
    {
        return $this->categorySlug.$this->brand.$this->min.$this->max.$this->color.$this->size.$this->rating !== '';
    }

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    #[Computed]
    public function products(): LengthAwarePaginator
    {
        $filters = new ProductFilters($this->categorySlug, $this->brand, $this->min, $this->max, $this->color, $this->size, $this->rating);

        return $this->baseQuery()
            ->forListing()
            ->tap($filters->apply(...))
            ->tap($this->applySort(...))
            ->paginate(self::PER_PAGE, pageName: 'sayfa');
    }

    /**
     * @param  Builder<Product>  $query
     */
    protected function applySort(Builder $query): void
    {
        (ProductSort::tryFrom($this->sort) ?? ProductSort::Newest)->apply($query);
    }

    /**
     * Kategori filtresinin seçenekleri; kategori sayfasında gerekmediği için boştur.
     *
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categoryOptions(): Collection
    {
        return Category::query()
            ->whereIn('id', $this->baseQuery()->select('category_id'))
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Brand>
     */
    #[Computed]
    public function brandOptions(): Collection
    {
        return Brand::query()
            ->whereIn('id', $this->baseQuery()->select('brand_id'))
            ->orderBy('name')
            ->get();
    }

    /**
     * @return SupportCollection<int, string>
     */
    #[Computed]
    public function colorOptions(): SupportCollection
    {
        return $this->variantOptions('color');
    }

    /**
     * @return SupportCollection<int, string>
     */
    #[Computed]
    public function sizeOptions(): SupportCollection
    {
        return $this->variantOptions('size');
    }

    /**
     * @return SupportCollection<int, string>
     */
    private function variantOptions(string $column): SupportCollection
    {
        return ProductVariant::query()
            ->whereIn('product_id', $this->baseQuery()->select('products.id'))
            ->whereNotNull($column)
            ->distinct()
            ->orderBy($column)
            ->pluck($column);
    }
}
