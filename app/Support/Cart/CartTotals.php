<?php

namespace App\Support\Cart;

/**
 * Sepet tutarları (kuruş).
 */
final readonly class CartTotals
{
    public int $subtotal;

    public int $shipping;

    public int $total;

    /**
     * @param  array<int, int>  $sellerSubtotals  satıcı id => ara toplam
     * @param  array<int, int>  $sellerShipping  satıcı id => kargo
     */
    public function __construct(
        public array $sellerSubtotals,
        public array $sellerShipping,
        public int $discount,
    ) {
        $this->subtotal = array_sum($sellerSubtotals);
        $this->shipping = array_sum($sellerShipping);
        $this->total = $this->subtotal - $discount + $this->shipping;
    }
}
