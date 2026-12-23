<?php

namespace App\Livewire\Forms;

use App\Models\Address;
use App\Support\TurkeyLocations;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Form;

class AddressForm extends Form
{
    #[Locked]
    public ?int $id = null;

    public string $title = '';

    public string $city = '';

    public string $district = '';

    public string $full_address = '';

    public bool $is_default = false;

    public function setAddress(Address $address): void
    {
        $this->id = $address->id;
        $this->fill($address->only(['title', 'city', 'district', 'full_address', 'is_default']));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:50'],
            'city' => ['required', Rule::in(TurkeyLocations::cities())],
            'district' => ['required', Rule::in(TurkeyLocations::districts($this->city))],
            'full_address' => ['required', 'string', 'min:10', 'max:500'],
            'is_default' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['title' => 'Adres başlığı', 'city' => 'İl', 'district' => 'İlçe', 'full_address' => 'Açık adres'];
    }
}
