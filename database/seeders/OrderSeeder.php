<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Enums\SubOrderStatus;
use App\Enums\UserRole;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\SubOrder;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Son 60 güne yayılmış ödenmiş siparişler ve teslim edilen ürünlerin yorumları.
 */
class OrderSeeder extends Seeder
{
    private const ORDER_COUNT = 80;

    private const FREE_SHIPPING_LIMIT = 300;

    private const SHIPPING_FEE = 49.90;

    private const COMMENTS = [
        3 => ['Fena değil, fiyatına göre idare eder.', 'Kargo biraz geç geldi ama ürün iyi.'],
        4 => ['Beklediğim gibi, memnun kaldım.', 'Kalitesi güzel, rengi fotoğraftakinden biraz farklı.'],
        5 => ['Çok beğendim, tavsiye ederim.', 'Hızlı kargo, özenli paketleme. Teşekkürler.', 'Tam istediğim gibi çıktı.'],
    ];

    public function run(): void
    {
        $customers = User::role(UserRole::Customer)->with('addresses')->get();
        $variants = ProductVariant::query()->with('product.category', 'product.seller')->get();

        foreach (range(1, self::ORDER_COUNT) as $number) {
            $this->createOrder(
                $customers->random(),
                $variants->random(fake()->numberBetween(1, 4)),
                now()->subDays(fake()->numberBetween(0, 60))->subMinutes(fake()->numberBetween(0, 600)),
            );
        }
    }

    /**
     * @param  Collection<int, ProductVariant>  $variants
     */
    private function createOrder(User $customer, Collection $variants, CarbonInterface $date): void
    {
        $quantities = $variants->mapWithKeys(fn (ProductVariant $variant): array => [$variant->id => fake()->randomElement([1, 1, 1, 2])]);

        $groups = $variants->groupBy(fn (ProductVariant $variant): int => $variant->product->seller_id);
        $shipping = $groups->map(fn (Collection $items): float => $this->total($items, $quantities) >= self::FREE_SHIPPING_LIMIT ? 0.0 : self::SHIPPING_FEE);

        /** @var Address $address */
        $address = $customer->addresses->firstOrFail();

        $order = Order::factory()->for($customer)->paid()->create([
            'address' => $address->only(['title', 'city', 'district', 'full_address']),
            'subtotal' => $this->total($variants, $quantities),
            'shipping' => $shipping->sum(),
            'total' => $this->total($variants, $quantities) + $shipping->sum(),
            'created_at' => $date,
        ]);

        Payment::factory()->for($order)->create(['provider' => 'simulator', 'amount' => $order->total, 'status' => PaymentStatus::Paid, 'created_at' => $date]);

        foreach ($groups as $sellerId => $items) {
            $status = $this->statusFor($date);

            $subOrder = SubOrder::factory()->for($order)->create([
                'seller_id' => $sellerId,
                'status' => $status,
                'subtotal' => $this->total($items, $quantities),
                'shipping' => $shipping[$sellerId],
                'commission_amount' => $items->sum(fn (ProductVariant $variant): float => $this->commission($variant, $quantities[$variant->id])),
                'delivered_at' => $status === SubOrderStatus::Delivered ? $date->addDays(5) : null,
                'cargo_company' => in_array($status, [SubOrderStatus::Shipped, SubOrderStatus::Delivered]) ? 'Örnek Kargo' : null,
                'tracking_number' => in_array($status, [SubOrderStatus::Shipped, SubOrderStatus::Delivered]) ? fake()->numerify('############') : null,
                'created_at' => $date,
            ]);

            foreach ($items as $variant) {
                $item = OrderItem::factory()->for($subOrder)->create([
                    'variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'price' => $variant->currentPrice(),
                    'quantity' => $quantities[$variant->id],
                    'commission_amount' => $this->commission($variant, $quantities[$variant->id]),
                    'created_at' => $date,
                ]);

                if ($status === SubOrderStatus::Delivered && fake()->boolean(70)) {
                    $rating = fake()->randomElement([3, 4, 4, 5, 5, 5]);

                    Review::factory()->for($customer)->approved()->create([
                        'product_id' => $variant->product_id,
                        'order_item_id' => $item->id,
                        'rating' => $rating,
                        'comment' => fake()->randomElement(self::COMMENTS[$rating]),
                        'created_at' => $date->addDays(5),
                    ]);
                }
            }
        }
    }

    /**
     * @param  Collection<int, ProductVariant>  $items
     * @param  SupportCollection<int, int>  $quantities  varyant id => adet
     */
    private function total(Collection $items, SupportCollection $quantities): float
    {
        return $items->sum(fn (ProductVariant $variant): float => (float) $variant->currentPrice() * $quantities[$variant->id]);
    }

    private function commission(ProductVariant $variant, int $quantity): float
    {
        $rate = $variant->product->seller->commission_rate ?? $variant->product->category->commission_rate;

        return round((float) $variant->currentPrice() * $quantity * (float) $rate / 100, 2);
    }

    private function statusFor(CarbonInterface $date): SubOrderStatus
    {
        return match (true) {
            $date->lt(now()->subDays(7)) => SubOrderStatus::Delivered,
            $date->lt(now()->subDays(3)) => SubOrderStatus::Shipped,
            $date->lt(now()->subDay()) => SubOrderStatus::Preparing,
            default => SubOrderStatus::Pending,
        };
    }
}
