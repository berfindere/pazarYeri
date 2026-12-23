<?php

namespace App\Livewire\Storefront;

use App\Enums\ProductSort;
use App\Livewire\Concerns\WithProductFilters;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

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
            ->when(trim($this->term) !== '', fn (Builder $query) => $query->matching($this->term));
    }

    /**
     * @param  Builder<Product>  $query
     */
    protected function applySort(Builder $query): void
    {
        if ($this->sort === '' && trim($this->term) !== '') {
            $query->orderByRelevance($this->term);
        }

        (ProductSort::tryFrom($this->sort) ?? ProductSort::Newest)->apply($query);
    }

    public function render(): View
    {
        return view('livewire.storefront.search-page')->title($this->term === '' ? 'Tüm ürünler' : "\"{$this->term}\" araması");
    }
}
