<?php

namespace App\Support\Cart;

use App\Models\CartItem;
use App\Models\Coupon;
use Illuminate\Support\Collection;

/**
 * Sepet sayfasının ve ödeme adımının kullandığı sepet görünümü.
 */
final readonly class CartSummary
{
    /**
     * @param  Collection<int, CartItem>  $items  satın alınabilir ürünler
     * @param  Collection<int, CartItem>  $unavailable  satıştan kalkan veya tükenen ürünler
     */
    public function __construct(
        public Collection $items,
        public Collection $unavailable,
        public CartTotals $totals,
        public ?Coupon $coupon,
        public ?string $couponError,
    ) {}

    public function isEmpty(): bool
    {
        return $this->items->isEmpty() && $this->unavailable->isEmpty();
    }

    /**
     * @return Collection<int, Collection<int, CartItem>>
     */
    public function itemsBySeller(): Collection
    {
        return $this->items->groupBy(fn (CartItem $item): int => $item->variant->product->seller_id);
    }
}
