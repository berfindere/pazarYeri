<?php

namespace App\Livewire\Storefront;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * @property-read Collection<int, ProductVariant> $variants
 * @property-read ProductVariant|null $variant
 * @property-read Collection<int, string> $colors
 * @property-read Collection<int, ProductVariant> $sizes
 */
#[Layout('layouts::storefront')]
class ProductPage extends Component
{
    #[Locked]
    public Product $product;

    #[Locked]
    public ?int $variantId = null;

    public function mount(): void
    {
        abort_unless($this->product->isVisible(), 404);

        $this->variantId = ($this->variants->firstWhere('stock', '>', 0) ?? $this->variants->first())?->id;
    }

    public function selectColor(string $color): void
    {
        $candidates = $this->variants->where('color', $color);

        // Seçili beden bu renkte de varsa korunur, yoksa stoktaki ilk beden seçilir.
        $variant = $candidates->firstWhere('size', $this->variant?->size)
            ?? $candidates->firstWhere('stock', '>', 0)
            ?? $candidates->first();

        $this->select($variant);
    }

    public function selectSize(string $size): void
    {
        $this->select(
            $this->variants->where('color', $this->variant?->color)->firstWhere('size', $size)
        );
    }

    public function addToCart(CartService $cart): void
    {
        $variant = $this->product->variants()->findOrFail($this->variantId);

        try {
            $cart->add($variant);
        } catch (ValidationException $exception) {
            Flux::toast(variant: 'danger', text: $exception->validator->errors()->first());

            return;
        }

        $this->dispatch('cart-updated', count: $cart->count());
        Flux::toast(variant: 'success', text: 'Ürün sepetinize eklendi.');
    }

    /**
     * @return Collection<int, ProductVariant>
     */
    #[Computed]
    public function variants(): Collection
    {
        return $this->product->variants()->orderBy('id')->get()->toBase();
    }

    #[Computed]
    public function variant(): ?ProductVariant
    {
        return $this->variants->firstWhere('id', $this->variantId);
    }

    /**
     * @return Collection<int, string>
     */
    #[Computed]
    public function colors(): Collection
    {
        return $this->variants->pluck('color')->filter()->unique()->values();
    }

    /**
     * Seçili renkteki bedenler.
     *
     * @return Collection<int, ProductVariant>
     */
    #[Computed]
    public function sizes(): Collection
    {
        return $this->variants
            ->where('color', $this->variant?->color)
            ->whereNotNull('size')
            ->values();
    }

    public function render(): View
    {
        $this->product->loadMissing(['brand', 'seller', 'category.parent', 'media'])->loadApprovedReviewStats();

        return view('livewire.storefront.product-page')->title($this->product->name);
    }

    private function select(?ProductVariant $variant): void
    {
        if ($variant !== null) {
            $this->variantId = $variant->id;
            unset($this->variant, $this->sizes);
        }
    }
}
