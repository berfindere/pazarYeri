<?php

namespace App\Livewire\Storefront;

use App\Enums\ProductSort;
use App\Livewire\Concerns\WithProductFilters;
use App\Models\Product;
use App\Services\ProductSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * @property-read string $correctedTerm
 */
#[Layout('layouts::storefront')]
class SearchPage extends Component
{
    use WithProductFilters;

    #[Url(as: 'q', except: '')]
    public string $term = '';

    protected function baseQuery(): Builder
    {
        return Product::query()
            ->visible()
            ->when(trim($this->term) !== '', fn (Builder $query) => app(ProductSearch::class)->apply($query, $this->term));
    }

    /**
     * @param  Builder<Product>  $query
     */
    protected function applySort(Builder $query): void
    {
        if ($this->sort === '' && trim($this->term) !== '') {
            $query->orderByRelevance($this->correctedTerm);
        }

        (ProductSort::tryFrom($this->sort) ?? ProductSort::Newest)->apply($query);
    }

    #[Computed]
    public function correctedTerm(): string
    {
        return trim($this->term) === '' ? '' : app(ProductSearch::class)->correct($this->term);
    }

    public function render(): View
    {
        return view('livewire.storefront.search-page')->title($this->term === '' ? 'Tüm ürünler' : "\"{$this->term}\" araması");
    }
}
