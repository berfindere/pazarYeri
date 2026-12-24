<?php

namespace App\Livewire\Account;

use App\Actions\Return\RequestReturn;
use App\Models\OrderItem;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Sipariş sayfasında her ürünün altındaki iade talebi bölümü.
 */
class ReturnItem extends Component
{
    #[Locked]
    public OrderItem $item;

    public string $reason = '';

    public function submit(RequestReturn $requestReturn): void
    {
        $this->authorize('requestReturn', $this->item);

        $this->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']], attributes: ['reason' => 'İade nedeni']);

        $requestReturn->handle($this->item, $this->reason);
        $this->item->refresh();

        Flux::modal("return-{$this->item->id}")->close();
        Flux::toast(variant: 'success', text: 'İade talebiniz satıcıya iletildi.');
    }
}
