<?php

namespace App\Livewire\Storefront;

use App\Enums\SellerStatus;
use App\Livewire\Concerns\WithProductFilters;
use App\Models\Product;
use App\Models\Seller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::storefront')]
class StorePage extends Component
{
    use WithProductFilters;

    #[Locked]
    public Seller $seller;

    public function mount(): void
    {
        abort_unless($this->seller->status === SellerStatus::Approved, 404);
    }

    protected function baseQuery(): Builder
    {
        return Product::query()->visible()->whereBelongsTo($this->seller);
    }

    public function render(): View
    {
        return view('livewire.storefront.store-page')->title($this->seller->store_name);
    }
}
