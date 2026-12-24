<?php

namespace App\Actions\Seller;

use App\Enums\SellerStatus;
use App\Models\Seller;
use App\Notifications\SellerApplicationReviewed;

class ReviewSellerApplication
{
    public function handle(Seller $seller, SellerStatus $status): void
    {
        if ($seller->status === $status) {
            return;
        }

        $seller->status = $status;
        $seller->save();

        $seller->user->notify(new SellerApplicationReviewed($seller, $status));
    }
}
