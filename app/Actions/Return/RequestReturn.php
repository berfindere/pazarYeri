<?php

namespace App\Actions\Return;

use App\Models\OrderItem;
use App\Models\ReturnRequest;
use App\Notifications\ReturnRequested;
use App\Services\RefundCalculator;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class RequestReturn
{
    public function __construct(private readonly RefundCalculator $refundCalculator) {}

    /**
     * Müşteri iade talebi açar, satıcıya haber gider.
     */
    public function handle(OrderItem $item, string $reason): ReturnRequest
    {
        return DB::transaction(function () use ($item, $reason): ReturnRequest {
            $order = $item->subOrder->order;

            $returnRequest = $item->returnRequest()->create([
                'reason' => $reason,
                // Kargo ücreti iade edilmez.
                'refund_amount' => Money::toDecimal($this->refundCalculator->calculate(
                    $item->totalInKurus(),
                    Money::toKurus($order->subtotal),
                    Money::toKurus($order->discount),
                )),
            ]);

            $item->subOrder->seller->user->notify(new ReturnRequested($returnRequest));

            return $returnRequest;
        });
    }
}
