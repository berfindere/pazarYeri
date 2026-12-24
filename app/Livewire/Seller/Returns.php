<?php

namespace App\Livewire\Seller;

use App\Actions\Return\ReviewReturn;
use App\Enums\ReturnStatus;
use App\Models\ReturnRequest;
use App\Payments\PaymentException;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('İade talepleri')]
class Returns extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('viewAny', ReturnRequest::class);
    }

    public function approve(ReturnRequest $returnRequest, ReviewReturn $reviewReturn): void
    {
        $this->review($returnRequest, true, $reviewReturn);
    }

    public function reject(ReturnRequest $returnRequest, ReviewReturn $reviewReturn): void
    {
        $this->review($returnRequest, false, $reviewReturn);
    }

    /**
     * @return LengthAwarePaginator<int, ReturnRequest>
     */
    #[Computed]
    public function returns(): LengthAwarePaginator
    {
        return ReturnRequest::query()
            ->whereRelation('orderItem.subOrder', 'seller_id', Auth::user()->seller?->id)
            ->with('orderItem.subOrder.order.user')
            // Bekleyen talepler en üstte
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [ReturnStatus::Pending->value])
            ->latest('id')
            ->paginate(15);
    }

    private function review(ReturnRequest $returnRequest, bool $approved, ReviewReturn $reviewReturn): void
    {
        $this->authorize('review', $returnRequest);

        try {
            $reviewReturn->handle($returnRequest, $approved);
        } catch (PaymentException $exception) {
            Flux::toast(variant: 'danger', text: $exception->getMessage());

            return;
        }

        unset($this->returns);
        Flux::toast(variant: 'success', text: $approved ? 'İade onaylandı, ödeme müşteriye geri gönderildi.' : 'İade reddedildi.');
    }
}
