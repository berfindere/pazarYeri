<?php

namespace App\Livewire\Storefront;

use App\Actions\Checkout\StartCheckout;
use App\Models\Address;
use App\Payments\PaymentException;
use App\Services\CartService;
use App\Support\Cart\CartSummary;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * @property-read CartSummary $summary
 * @property-read Collection<int, Address> $addresses
 */
#[Layout('layouts::storefront')]
#[Title('Ödeme')]
class Checkout extends Component
{
    public string $addressId = '';

    public bool $acceptsContract = false;

    #[Locked]
    public string $idempotencyKey = '';

    public function mount(): void
    {
        if ($this->summary->items->isEmpty()) {
            $this->redirectRoute('cart');

            return;
        }

        $this->idempotencyKey = (string) Str::uuid();
        $this->addressId = (string) $this->addresses->first()?->id;
    }

    public function pay(StartCheckout $startCheckout): void
    {
        $this->validate([
            'addressId' => ['required', Rule::exists(Address::class, 'id')->where('user_id', Auth::id())],
            'acceptsContract' => ['accepted'],
        ], [
            'addressId.*' => 'Teslimat adresi seçin.',
            'acceptsContract.accepted' => 'Devam etmek için sözleşmeyi onaylayın.',
        ]);

        try {
            $url = $startCheckout->handle(
                Auth::user(),
                Address::query()->findOrFail((int) $this->addressId),
                $this->idempotencyKey,
                (string) request()->ip(),
            );
        } catch (PaymentException $exception) {
            $this->addError('payment', $exception->getMessage());

            return;
        }

        $this->redirect($url);
    }

    #[Computed]
    public function summary(): CartSummary
    {
        return app(CartService::class)->summary();
    }

    /**
     * @return Collection<int, Address>
     */
    #[Computed]
    public function addresses(): Collection
    {
        return Auth::user()->addresses()->orderByDesc('is_default')->latest('id')->get();
    }
}
