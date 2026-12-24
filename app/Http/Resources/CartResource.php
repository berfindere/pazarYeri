<?php

namespace App\Http\Resources;

use App\Models\CartItem;
use App\Support\Cart\CartSummary;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CartSummary
 */
class CartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'items' => $this->items->map($this->item(...))->values(),
            // Satıştan kalkan veya tükenen ürünler toplama girmez.
            'unavailable_items' => $this->unavailable->map(fn (CartItem $item): array => ['id' => $item->id, 'name' => $item->variant->product?->name])->values(),
            'coupon' => $this->couponError === null ? $this->coupon?->code : null,
            'subtotal' => Money::toDecimal($this->totals->subtotal),
            'shipping' => Money::toDecimal($this->totals->shipping),
            'discount' => Money::toDecimal($this->totals->discount),
            'total' => Money::toDecimal($this->totals->total),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(CartItem $item): array
    {
        $variant = $item->variant;

        return [
            'id' => $item->id,
            'variant_id' => $variant->id,
            'name' => $variant->product->name,
            'variant' => $variant->label(),
            'seller' => $variant->product->seller->store_name,
            'price' => $variant->currentPrice(),
            'quantity' => $item->quantity,
            'total' => Money::toDecimal(Money::toKurus($variant->currentPrice()) * $item->quantity),
            'image' => $variant->product->thumbUrl(),
        ];
    }
}
