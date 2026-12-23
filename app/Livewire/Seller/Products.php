<?php

namespace App\Livewire\Seller;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Ürünlerim')]
class Products extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $term = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Product::class);
    }

    public function updatedTerm(): void
    {
        $this->resetPage();
    }

    public function toggleStatus(Product $product): void
    {
        $this->authorize('update', $product);

        $product->update([
            'status' => $product->status === ProductStatus::Active ? ProductStatus::Passive : ProductStatus::Active,
        ]);

        unset($this->products);
    }

    public function updateStock(ProductVariant $variant, string $stock): void
    {
        $this->authorize('update', $variant->product);

        $validator = Validator::make(['stock' => $stock], ['stock' => ['required', 'integer', 'between:0,1000000']], attributes: ['stock' => 'Stok']);

        if ($validator->fails()) {
            Flux::toast(variant: 'danger', text: $validator->errors()->first());

            return;
        }

        $variant->update(['stock' => (int) $stock]);
        unset($this->products);

        Flux::toast(variant: 'success', text: 'Stok güncellendi.');
    }

    public function delete(Product $product): void
    {
        $this->authorize('delete', $product);

        // Eski siparişler ürüne baktığı için kayıt gizlenir, tamamen silinmez.
        $product->delete();
        unset($this->products);

        Flux::toast(variant: 'success', text: "\"{$product->name}\" silindi.");
    }

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    #[Computed]
    public function products(): LengthAwarePaginator
    {
        return Product::query()
            ->where('seller_id', Auth::user()->seller?->id)
            ->with(['category', 'variants', 'media'])
            ->when(trim($this->term) !== '', fn ($query) => $query->matching($this->term))
            ->latest('id')
            ->paginate(15);
    }
}
