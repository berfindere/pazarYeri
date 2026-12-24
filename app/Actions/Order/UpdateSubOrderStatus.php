<?php

namespace App\Actions\Order;

use App\Enums\SubOrderStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\ProductVariant;
use App\Models\SubOrder;
use App\Notifications\SubOrderStatusChanged;
use App\Payments\PaymentException;
use App\Services\RefundCalculator;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Alt siparişi bir sonraki duruma geçirir ve müşteriye haber verir.
 */
class UpdateSubOrderStatus
{
    public function __construct(
        private readonly RefundPayment $refundPayment,
        private readonly RefundCalculator $refundCalculator,
    ) {}

    /**
     * @throws InvalidStatusTransitionException geçiş tanımlı değilse
     * @throws PaymentException iptalde para iade edilemezse
     */
    public function handle(SubOrder $subOrder, SubOrderStatus $status, ?string $cargoCompany = null, ?string $trackingNumber = null): SubOrder
    {
        return DB::transaction(function () use ($subOrder, $status, $cargoCompany, $trackingNumber): SubOrder {
            // Kilit, aynı anda gelen iki isteğin durumu iki kez değiştirmesini önler.
            $subOrder = SubOrder::query()->lockForUpdate()->findOrFail($subOrder->id);

            if (! $subOrder->status->canTransitionTo($status)) {
                throw InvalidStatusTransitionException::between($subOrder->status, $status);
            }

            $subOrder->status = $status;

            if ($status === SubOrderStatus::Shipped) {
                $subOrder->cargo_company = $cargoCompany;
                $subOrder->tracking_number = $trackingNumber;
            }

            if ($status === SubOrderStatus::Delivered) {
                $subOrder->delivered_at = now();
            }

            $subOrder->save();

            if ($status === SubOrderStatus::Cancelled) {
                $this->cancel($subOrder);
            }

            $subOrder->order->user?->notify(new SubOrderStatusChanged($subOrder, $status));

            return $subOrder;
        });
    }

    /**
     * Ürünler stoğa döner, bu satıcının ürün ve kargo tutarı iade edilir.
     */
    private function cancel(SubOrder $subOrder): void
    {
        foreach ($subOrder->items as $item) {
            ProductVariant::query()->whereKey($item->variant_id)->increment('stock', $item->quantity);
        }

        $order = $subOrder->order;

        $this->refundPayment->handle($order, Money::toKurus($subOrder->shipping) + $this->refundCalculator->calculate(
            Money::toKurus($subOrder->subtotal),
            Money::toKurus($order->subtotal),
            Money::toKurus($order->discount),
        ));
    }
}
