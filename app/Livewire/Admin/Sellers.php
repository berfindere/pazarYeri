<?php

namespace App\Livewire\Admin;

use App\Enums\SellerStatus;
use App\Models\Seller;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Satıcılar')]
class Sellers extends Component
{
    use WithPagination;

    #[Url(as: 'durum', except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Seller::class);
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function approve(Seller $seller): void
    {
        $this->review($seller, SellerStatus::Approved);
    }

    public function reject(Seller $seller): void
    {
        $this->review($seller, SellerStatus::Rejected);
    }

    /**
     * @return LengthAwarePaginator<int, Seller>
     */
    #[Computed]
    public function sellers(): LengthAwarePaginator
    {
        return Seller::query()
            ->with('user')
            ->withCount('products')
            ->when(SellerStatus::tryFrom($this->status), fn ($query, SellerStatus $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20);
    }

    private function review(Seller $seller, SellerStatus $status): void
    {
        $this->authorize('review', $seller);

        $seller->status = $status;
        $seller->save();
        unset($this->sellers);

        Flux::toast(variant: 'success', text: "{$seller->store_name}: {$status->label()}.");
    }
}
