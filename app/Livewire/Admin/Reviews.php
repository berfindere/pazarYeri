<?php

namespace App\Livewire\Admin;

use App\Models\Review;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Yorumlar')]
class Reviews extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('viewAny', Review::class);
    }

    public function approve(Review $review): void
    {
        $this->authorize('update', $review);

        $review->is_approved = true;
        $review->save();
        unset($this->reviews);

        Flux::toast(variant: 'success', text: 'Yorum yayınlandı.');
    }

    public function delete(Review $review): void
    {
        $this->authorize('delete', $review);

        $review->delete();
        unset($this->reviews);

        Flux::toast(variant: 'success', text: 'Yorum silindi.');
    }

    /**
     * @return LengthAwarePaginator<int, Review>
     */
    #[Computed]
    public function reviews(): LengthAwarePaginator
    {
        return Review::query()
            ->with(['user', 'product'])
            ->orderBy('is_approved')
            ->latest('id')
            ->paginate(15);
    }
}
