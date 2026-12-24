<?php

namespace App\Livewire\Seller;

use App\Enums\SubOrderStatus;
use App\Models\SubOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Siparişler')]
class Orders extends Component
{
    use WithPagination;

    #[Url(as: 'durum', except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', SubOrder::class);
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, SubOrder>
     */
    #[Computed]
    public function orders(): LengthAwarePaginator
    {
        return SubOrder::query()
            ->where('seller_id', Auth::user()->seller?->id)
            ->with(['order.user', 'items'])
            ->when(SubOrderStatus::tryFrom($this->status), fn ($query, SubOrderStatus $status) => $query->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate(15);
    }
}
