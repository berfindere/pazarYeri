<?php

namespace App\Policies;

use App\Enums\SubOrderStatus;
use App\Models\OrderItem;
use App\Models\User;

class OrderItemPolicy
{
    /**
     * Teslim edilen ürün için 14 gün içinde, bir kez iade istenebilir.
     */
    public function requestReturn(User $user, OrderItem $item): bool
    {
        return $this->isDeliveredTo($user, $item)
            && $item->subOrder->isWithinReturnPeriod()
            && $item->returnRequest()->doesntExist();
    }

    /**
     * Yalnızca ürünü teslim alan müşteri, her satın alma için bir yorum yazabilir.
     */
    public function review(User $user, OrderItem $item): bool
    {
        return $this->isDeliveredTo($user, $item) && $item->review()->doesntExist();
    }

    private function isDeliveredTo(User $user, OrderItem $item): bool
    {
        return $item->subOrder->status === SubOrderStatus::Delivered
            && $item->subOrder->order->user_id === $user->id;
    }
}
