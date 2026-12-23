<?php

namespace App\Livewire\Account;

use App\Actions\Address\DeleteAddress;
use App\Actions\Address\SaveAddress;
use App\Livewire\Forms\AddressForm;
use App\Models\Address;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Adreslerim')]
class Addresses extends Component
{
    public AddressForm $form;

    public function create(): void
    {
        $this->resetForm();
        Flux::modal('address-form')->show();
    }

    public function edit(Address $address): void
    {
        $this->authorize('update', $address);

        $this->resetForm();
        $this->form->setAddress($address);
        Flux::modal('address-form')->show();
    }

    public function updatedFormCity(): void
    {
        $this->form->district = '';
    }

    public function save(SaveAddress $saveAddress): void
    {
        $address = $this->form->id === null ? null : Address::query()->findOrFail($this->form->id);

        if ($address !== null) {
            $this->authorize('update', $address);
        }

        /** @var array{title: string, city: string, district: string, full_address: string, is_default: bool} $data */
        $data = $this->form->validate();
        $saveAddress->handle(Auth::user(), $address, $data);

        $this->resetForm();
        unset($this->addresses);
        Flux::modal('address-form')->close();
        Flux::toast(variant: 'success', text: 'Adres kaydedildi.');
    }

    public function makeDefault(Address $address, SaveAddress $saveAddress): void
    {
        $this->authorize('update', $address);

        /** @var array{title: string, city: string, district: string, full_address: string, is_default: bool} $data */
        $data = [...$address->only(['title', 'city', 'district', 'full_address']), 'is_default' => true];
        $saveAddress->handle(Auth::user(), $address, $data);
        unset($this->addresses);
    }

    public function delete(Address $address, DeleteAddress $deleteAddress): void
    {
        $this->authorize('delete', $address);

        $deleteAddress->handle($address);
        unset($this->addresses);
        Flux::toast(variant: 'success', text: 'Adres silindi.');
    }

    /**
     * @return Collection<int, Address>
     */
    #[Computed]
    public function addresses(): Collection
    {
        return Auth::user()->addresses()->orderByDesc('is_default')->latest('id')->get();
    }

    private function resetForm(): void
    {
        $this->form->reset();
        $this->resetErrorBag();
    }
}
