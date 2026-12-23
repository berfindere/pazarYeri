<?php

namespace App\Livewire\Storefront;

use App\Enums\ProductSort;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::storefront')]
class CategoryPage extends Component
{
    use WithPagination;

    public const PER_PAGE = 24;

    #[Locked]
    public Category $category;

    #[Url(as: 'sirala', except: ProductSort::Newest->value)]
    public string $sort = ProductSort::Newest->value;

    public function updatedSort(): void
    {
        $this->resetPage('sayfa');
    }

    /**
     * Ana kategori sayfasında alt kategorilerin ürünleri de listelenir.
     *
     * @return LengthAwarePaginator<int, Product>
     */
    #[Computed]
    public function products(): LengthAwarePaginator
    {
        $sort = ProductSort::tryFrom($this->sort) ?? ProductSort::Newest;

        return Product::query()
            ->visible()
            ->forListing()
            ->whereIn('category_id', $this->category->children->pluck('id')->push($this->category->id))
            ->tap($sort->apply(...))
            ->paginate(self::PER_PAGE, pageName: 'sayfa');
    }

    public function render(): View
    {
        return view('livewire.storefront.category-page')->title($this->category->name);
    }
}
