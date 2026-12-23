<?php

namespace App\Livewire\Storefront;

use App\Services\CartService;
use App\Support\Cart\CartSummary;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * @property-read CartSummary $summary
 */
#[Layout('layouts::storefront')]
#[Title('Sepetim')]
class CartPage extends Component
{
    public string $couponCode = '';

    /** @var array<int, string> */
    #[Locked]
    public array $reducedProducts = [];

    protected CartService $cart;

    public function boot(CartService $cart): void
    {
        $this->cart = $cart;
    }

    public function mount(): void
    {
        $this->reducedProducts = $this->cart->syncWithStock();
    }

    public function setQuantity(int $itemId, int $quantity): void
    {
        $this->resetErrorBag();

        try {
            $this->cart->setQuantity($itemId, $quantity);
        } catch (ValidationException $exception) {
            // Hata, ilgili ürünün satırında gösterilir.
            $this->addError("item.{$itemId}", $exception->validator->errors()->first());
        }

        $this->refreshCart();
    }

    public function remove(int $itemId): void
    {
        $this->cart->remove($itemId);
        $this->refreshCart();
    }

    public function applyCoupon(): void
    {
        $this->validate(['couponCode' => ['required', 'string', 'max:50']], attributes: ['couponCode' => 'Kupon kodu']);

        $this->cart->applyCoupon($this->couponCode);
        $this->reset('couponCode');
        $this->refreshCart();
    }

    public function removeCoupon(): void
    {
        $this->cart->removeCoupon();
        $this->refreshCart();
    }

    #[Computed]
    public function summary(): CartSummary
    {
        return $this->cart->summary();
    }

    private function refreshCart(): void
    {
        unset($this->summary);
        $this->dispatch('cart-updated', count: $this->cart->count());
    }
}
