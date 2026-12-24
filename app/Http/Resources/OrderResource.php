<?php

namespace App\Http\Resources;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SubOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'order_number' => $this->order_number,
            'created_at' => $this->created_at?->toIso8601String(),
            'payment_status' => $this->payment_status->value,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'shipping' => $this->shipping,
            'total' => $this->total,
            'address' => $this->address,
            'sellers' => $this->subOrders->map(fn (SubOrder $subOrder): array => [
                'seller' => $subOrder->seller->store_name,
                'status' => $subOrder->status->value,
                'status_label' => $subOrder->status->label(),
                'cargo_company' => $subOrder->cargo_company,
                'tracking_number' => $subOrder->tracking_number,
                'items' => $subOrder->items->map(fn (OrderItem $item): array => [
                    'name' => $item->product_name,
                    'price' => $item->price,
                    'quantity' => $item->quantity,
                ])->values(),
            ])->values(),
        ];
    }
}
