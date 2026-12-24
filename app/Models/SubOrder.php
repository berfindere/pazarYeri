<?php

namespace App\Models;

use App\Enums\SubOrderStatus;
use Carbon\CarbonInterface;
use Database\Factories\SubOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property SubOrderStatus $status
 * @property CarbonInterface|null $delivered_at
 */
#[Fillable(['order_id', 'seller_id', 'status', 'subtotal', 'shipping', 'commission_amount', 'cargo_company', 'tracking_number', 'delivered_at'])]
class SubOrder extends Model
{
    public const RETURN_DAYS = 14;

    /** @use HasFactory<SubOrderFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubOrderStatus::class,
            'subtotal' => 'decimal:2',
            'shipping' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Seller, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->chaperone();
    }

    /**
     * Teslimden sonraki 14 gün.
     */
    public function isWithinReturnPeriod(): bool
    {
        return $this->delivered_at?->gte(now()->subDays(self::RETURN_DAYS)) === true;
    }
}
