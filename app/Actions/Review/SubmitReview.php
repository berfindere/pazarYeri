<?php

namespace App\Actions\Review;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;

class SubmitReview
{
    /**
     * Yorum, admin onaylayana kadar ürün sayfasında görünmez.
     */
    public function handle(User $user, Product $product, OrderItem $item, int $rating, ?string $comment): Review
    {
        return Review::query()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'order_item_id' => $item->id,
            'rating' => $rating,
            'comment' => $comment,
        ]);
    }
}
