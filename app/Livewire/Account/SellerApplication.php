<?php

namespace App\Livewire\Account;

use App\Actions\Seller\SubmitSellerApplication;
use App\Models\Seller;
use App\Rules\TurkishIban;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * @property-read Seller|null $seller
 */
#[Title('Satıcı başvurusu')]
class SellerApplication extends Component
{
    public string $store_name = '';

    public string $tax_number = '';

    public string $iban = '';

    public function mount(): void
    {
        if ($this->seller !== null) {
            $this->fill($this->seller->only('store_name', 'tax_number', 'iban'));
        }
    }

    public function submit(SubmitSellerApplication $submitApplication): void
    {
        $this->authorize('apply', Seller::class);

        $this->iban = Str::upper((string) preg_replace('/\s+/', '', $this->iban));

        $submitApplication->handle(Auth::user(), $this->validate([
            'store_name' => ['required', 'string', 'min:3', 'max:100'],
            'tax_number' => ['required', 'regex:/^\d{10,11}$/'],
            'iban' => ['required', new TurkishIban],
        ], [
            'tax_number.regex' => 'Vergi numarası 10, şahıs şirketleri için TC kimlik numarası 11 haneli olmalıdır.',
        ]));

        unset($this->seller);
        Auth::user()->unsetRelation('seller');

        Flux::toast(variant: 'success', text: 'Başvurunuz alındı.');
    }

    #[Computed]
    public function seller(): ?Seller
    {
        return Auth::user()->seller()->first();
    }
}
