<?php

namespace App\Actions\Return;

use App\Actions\Order\RefundPayment;
use App\Enums\ReturnStatus;
use App\Enums\SubOrderStatus;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\SubOrder;
use App\Notifications\ReturnReviewed;
use App\Payments\PaymentException;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class ReviewReturn
{
    public function __construct(private readonly RefundPayment $refundPayment) {}

    /**
     * Satıcı iadeyi onaylar veya reddeder. Onayda ürün stoğa döner, para iade edilir.
     *
     * @throws PaymentException para iade edilemezse; talep beklemede kalır
     */
    public function handle(ReturnRequest $returnRequest, bool $approved): ReturnRequest
    {
        return DB::transaction(function () use ($returnRequest, $approved): ReturnRequest {
            $returnRequest = ReturnRequest::query()->lockForUpdate()->findOrFail($returnRequest->id);

            // Çift tıklamada ikinci istek bir şey yapmaz.
            if ($returnRequest->status !== ReturnStatus::Pending) {
                return $returnRequest;
            }

            $returnRequest->status = $approved ? ReturnStatus::Approved : ReturnStatus::Rejected;
            $returnRequest->save();

            $item = $returnRequest->orderItem;
            $order = $item->subOrder->order;

            if ($approved) {
                ProductVariant::query()->whereKey($item->variant_id)->increment('stock', $item->quantity);
                $this->refundPayment->handle($order, Money::toKurus($returnRequest->refund_amount));
                $this->closeSubOrderIfFullyReturned($item->subOrder);
            }

            $order->user?->notify(new ReturnReviewed($returnRequest));

            return $returnRequest;
        });
    }

    /**
     * Tüm ürünleri iade edilen alt sipariş "İade" durumuna geçer.
     */
    private function closeSubOrderIfFullyReturned(SubOrder $subOrder): void
    {
        $hasKeptItem = $subOrder->items()
            ->whereDoesntHave('returnRequest', fn ($request) => $request->where('status', ReturnStatus::Approved))
            ->exists();

        if (! $hasKeptItem && $subOrder->status->canTransitionTo(SubOrderStatus::Returned)) {
            $subOrder->update(['status' => SubOrderStatus::Returned]);
        }
    }
}
