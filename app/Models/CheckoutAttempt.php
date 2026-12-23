<?php

namespace App\Models;

use App\Enums\CheckoutStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @phpstan-type CheckoutLine array{variant_id: int, seller_id: int, product_name: string, category: string, price: string, quantity: int, commission_rate: string}
 *
 * @property CheckoutStatus $status
 * @property array{title: string, city: string, district: string, full_address: string} $address
 * @property array<int, CheckoutLine> $lines
 * @property array<int, string> $seller_shipping satıcı id => kargo
 */
#[Fillable(['idempotency_key', 'user_id', 'coupon_id', 'provider', 'address', 'lines', 'seller_shipping', 'subtotal', 'discount', 'shipping', 'total'])]
class CheckoutAttempt extends Model
{
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CheckoutStatus::class,
            'address' => 'array',
            'lines' => 'array',
            'seller_shipping' => 'array',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'shipping' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function totalInKurus(): int
    {
        return Money::toKurus($this->total);
    }

    /**
     * Bekleyen denemeyi tek seferde sonuçlandırır. Aynı anda gelen iki istekten yalnızca biri true alır.
     */
    public function finishAs(CheckoutStatus $status, ?string $error = null): bool
    {
        $updated = self::query()
            ->whereKey($this->id)
            ->where('status', CheckoutStatus::Pending)
            ->update(['status' => $status, 'error' => $error === null ? null : mb_substr($error, 0, 255)]);

        $this->refresh();

        return $updated === 1;
    }
}
