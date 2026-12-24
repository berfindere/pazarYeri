<?php

namespace App\Livewire\Storefront;

use App\Actions\Review\SubmitReview;
use App\Enums\SubOrderStatus;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * @property-read OrderItem|null $reviewableItem
 */
class ProductReviews extends Component
{
    use WithPagination;

    #[Locked]
    public Product $product;

    public string $rating = '';

    public string $comment = '';

    public function submit(SubmitReview $submitReview): void
    {
        $item = $this->reviewableItem;
        abort_if($item === null, 403);
        $this->authorize('review', $item);

        $this->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], ['rating.required' => 'Bir puan seçin.'], ['comment' => 'Yorum']);

        $submitReview->handle(Auth::user(), $this->product, $item, (int) $this->rating, trim($this->comment) ?: null);

        $this->reset('rating', 'comment');
        unset($this->reviewableItem);
        Flux::toast(variant: 'success', text: 'Teşekkürler! Yorumunuz onaylandıktan sonra görünecek.');
    }

    /**
     * Müşterinin teslim aldığı ve henüz yorumlamadığı satın alma; yoksa form görünmez.
     */
    #[Computed]
    public function reviewableItem(): ?OrderItem
    {
        return OrderItem::query()
            ->whereRelation('variant', 'product_id', $this->product->id)
            ->whereRelation('subOrder', 'status', SubOrderStatus::Delivered)
            ->whereRelation('subOrder.order', 'user_id', Auth::id())
            ->doesntHave('review')
            ->when(Auth::guest(), fn ($query) => $query->whereRaw('1 = 0'))
            ->oldest('id')
            ->first();
    }

    /**
     * @return LengthAwarePaginator<int, Review>
     */
    #[Computed]
    public function reviews(): LengthAwarePaginator
    {
        return $this->product->reviews()
            ->where('is_approved', true)
            ->with('user')
            ->latest()
            ->latest('id')
            ->paginate(5, pageName: 'yorumlar');
    }
}
