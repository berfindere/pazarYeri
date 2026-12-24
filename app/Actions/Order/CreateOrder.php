<?php

namespace App\Actions\Order;

use App\Enums\CheckoutStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Cart;
use App\Models\CheckoutAttempt;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Notifications\OrderPlaced;
use App\Notifications\SellerOrderReceived;
use App\Payments\PaymentResult;
use App\Services\CommissionCalculator;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ödenmiş sepeti siparişe çevirir. Hepsi tek transaction içindedir: bir adım
 * başarısız olursa sipariş, stok, kupon ve sepet olduğu gibi kalır.
 *
 * @phpstan-import-type CheckoutLine from CheckoutAttempt
 */
class CreateOrder
{
    public function __construct(private readonly CommissionCalculator $commission) {}

    /**
     * @throws InsufficientStockException ürün ödeme sırasında tükendiyse
     */
    public function handle(CheckoutAttempt $attempt, PaymentResult $payment): void
    {
        DB::transaction(function () use ($attempt, $payment): void {
            // Aynı ödeme dönüşü iki kez gelirse ikincisi burada bekler ve sonuçlanmış denemeyi görür.
            $attempt = CheckoutAttempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if ($attempt->status !== CheckoutStatus::Pending) {
                return;
            }

            $lines = collect($attempt->lines);

            $this->reserveStock($lines);
            $order = $this->createOrder($attempt, $lines);

            $order->payments()->create([
                'provider' => $attempt->provider,
                'transaction_id' => $payment->transactionId,
                'amount' => $attempt->total,
                'status' => PaymentStatus::Paid,
                'raw_response' => $payment->raw,
            ]);

            // Sepet silinince üzerindeki kupon da kalkar; kupon kullanımı ödenmiş siparişlerden sayılır.
            Cart::query()->where('user_id', $attempt->user_id)->delete();

            $attempt->forceFill(['status' => CheckoutStatus::Completed, 'order_id' => $order->id])->save();

            $order->user?->notify(new OrderPlaced($order));
        });
    }

    /**
     * Varyant satırları kilitlenir; son ürünü iki müşteri aynı anda alamaz.
     *
     * @param  Collection<int, CheckoutLine>  $lines
     */
    private function reserveStock(Collection $lines): void
    {
        // Hep aynı sırayla kilitlemek iki siparişin birbirini beklemesini (deadlock) önler.
        $variants = ProductVariant::query()
            ->whereKey($lines->pluck('variant_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($lines as $line) {
            $variant = $variants->get($line['variant_id']);

            if ($variant === null || $variant->stock < $line['quantity']) {
                throw InsufficientStockException::for($line['product_name']);
            }

            $variant->decrement('stock', $line['quantity']);
        }
    }

    /**
     * @param  Collection<int, CheckoutLine>  $lines
     */
    private function createOrder(CheckoutAttempt $attempt, Collection $lines): Order
    {
        $order = Order::query()->create([
            'user_id' => $attempt->user_id,
            'coupon_id' => $attempt->coupon_id,
            'order_number' => 'AG'.now()->format('ymd').Str::upper(Str::random(8)),
            'address' => $attempt->address,
            'subtotal' => $attempt->subtotal,
            'discount' => $attempt->discount,
            'shipping' => $attempt->shipping,
            'total' => $attempt->total,
            'payment_status' => PaymentStatus::Paid,
        ]);

        // Her satıcı için bir alt sipariş
        foreach ($lines->groupBy('seller_id') as $sellerId => $sellerLines) {
            $items = $sellerLines->map(fn (array $line): array => [
                'variant_id' => $line['variant_id'],
                'product_name' => $line['product_name'],
                'price' => $line['price'],
                'quantity' => $line['quantity'],
                'commission_amount' => Money::toDecimal(
                    $this->commission->calculate(Money::toKurus($line['price']) * $line['quantity'], $line['commission_rate'])
                ),
            ]);

            $subOrder = $order->subOrders()->create([
                'seller_id' => $sellerId,
                'subtotal' => Money::toDecimal($items->sum(fn (array $item): int => Money::toKurus($item['price']) * $item['quantity'])),
                'shipping' => $attempt->seller_shipping[$sellerId],
                'commission_amount' => Money::toDecimal($items->sum(fn (array $item): int => Money::toKurus($item['commission_amount']))),
            ]);

            $subOrder->items()->createMany($items->all());
            $subOrder->seller->user->notify(new SellerOrderReceived($subOrder));
        }

        return $order;
    }
}
