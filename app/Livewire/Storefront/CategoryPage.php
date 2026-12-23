<?php

namespace App\Livewire\Storefront;

use App\Livewire\Concerns\WithProductFilters;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::storefront')]
class CategoryPage extends Component
{
    use WithProductFilters;

    #[Locked]
    public Category $category;

    /**
     * Ana kategori sayfasında alt kategorilerin ürünleri de listelenir.
     */
    protected function baseQuery(): Builder
    {
        return Product::query()
            ->visible()
            ->whereIn('category_id', $this->category->children->pluck('id')->push($this->category->id));
    }

    /**
     * Alt kategoriler sayfanın üstünde bağlantı olarak durur, ayrıca filtre gerekmez.
     *
     * @return Collection<int, Category>
     */
    #[Computed]
    public function categoryOptions(): Collection
    {
        return new Collection;
    }

    public function render(): View
    {
        return view('livewire.storefront.category-page')->title($this->category->name);
    }
}
