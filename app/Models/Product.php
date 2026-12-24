<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerStatus;
use App\Enums\SubOrderStatus;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property ProductStatus $status
 * @property int $approved_reviews_count forListing() veya loadApprovedReviewStats() ile gelir
 * @property float|null $approved_reviews_avg
 */
#[Fillable(['seller_id', 'category_id', 'brand_id', 'name', 'slug', 'description', 'status'])]
class Product extends Model implements HasMedia
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, InteractsWithMedia, Searchable, SoftDeletes;

    protected $attributes = [
        'status' => 'passive',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Seller, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    /**
     * @return HasManyThrough<OrderItem, ProductVariant, $this>
     */
    public function orderItems(): HasManyThrough
    {
        return $this->hasManyThrough(OrderItem::class, ProductVariant::class, secondKey: 'variant_id');
    }

    /**
     * Vitrinde görünen ürünler: ürün aktif ve satıcısı onaylı olmalıdır.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('products.status', ProductStatus::Active)
            ->whereHas('seller', fn (Builder $seller) => $seller->where('status', SellerStatus::Approved));
    }

    /**
     * Ürün kartının ihtiyaç duyduğu her şeyi önceden yükler (N+1 olmaması için).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forListing(Builder $query): void
    {
        $query->with(['brand', 'variants', 'media'])
            ->withCount(['reviews as approved_reviews_count' => fn (Builder $reviews) => $reviews->where('is_approved', true)])
            ->withAvg(['reviews as approved_reviews_avg' => fn (Builder $reviews) => $reviews->where('is_approved', true)], 'rating');
    }

    /**
     * Ödenmiş siparişlerdeki satış adedine göre, en az bir kez satılmış ürünler.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function bestSelling(Builder $query): void
    {
        $sold = fn (Builder $items) => $items->whereHas('subOrder', fn (Builder $subOrder) => $subOrder
            ->whereNotIn('status', [SubOrderStatus::Cancelled, SubOrderStatus::Returned])
            ->whereHas('order', fn (Builder $order) => $order->where('payment_status', PaymentStatus::Paid)));

        $query->whereHas('orderItems', $sold)
            ->withSum(['orderItems as sold_quantity' => $sold], 'quantity')
            ->orderByDesc('sold_quantity');
    }

    /**
     * Aranan her kelime ürün adında veya marka adında geçmelidir. Slug sayesinde
     * "ayakkabi" yazan da "Ayakkabı" ürünlerini bulur.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $term): void
    {
        $words = Str::of($term)->replace(['%', '_', '\\'], ' ')->squish()->explode(' ')
            ->filter(fn (string $word): bool => Str::slug($word) !== '');

        if ($words->isEmpty()) {
            $query->whereRaw('1 = 0');
        }

        foreach ($words as $word) {
            $slug = Str::slug($word);

            $query->where(fn (Builder $match) => $match
                ->whereLike('products.name', "%{$word}%")
                ->orWhereLike('products.slug', "%{$slug}%")
                ->orWhereHas('brand', fn (Builder $brand) => $brand->whereLike('slug', "%{$slug}%")));
        }
    }

    /**
     * MySQL FULLTEXT puanına göre en ilgili ürün önce gelir.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderByRelevance(Builder $query, string $term): void
    {
        if (DB::getDriverName() === 'mysql') {
            $query->orderByRaw('MATCH (products.name) AGAINST (? IN NATURAL LANGUAGE MODE) DESC', [$term]);
        }
    }

    public function isVisible(): bool
    {
        return $this->status === ProductStatus::Active
            && $this->seller->status === SellerStatus::Approved;
    }

    public function cheapestVariant(): ?ProductVariant
    {
        return $this->variants->sortBy(fn (ProductVariant $variant): float => (float) $variant->currentPrice())->first();
    }

    public function isInStock(): bool
    {
        return $this->variants->contains(fn (ProductVariant $variant): bool => $variant->stock > 0);
    }

    public function loadApprovedReviewStats(): static
    {
        $approved = fn (Builder $reviews) => $reviews->where('is_approved', true);

        return $this
            ->loadCount(['reviews as approved_reviews_count' => $approved])
            ->loadAvg(['reviews as approved_reviews_avg' => $approved], 'rating');
    }

    /**
     * Arama motoruna (Meilisearch) gönderilen alanlar.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'slug' => $this->slug, 'brand' => $this->brand?->name];
    }

    public function shouldBeSearchable(): bool
    {
        $this->loadMissing(['seller', 'brand']);

        return $this->isVisible();
    }

    /**
     * Küçük resim kuyrukta üretilir; hazır olana kadar özgün görsel gösterilir.
     */
    public function thumbUrl(): string
    {
        $image = $this->getFirstMedia('images');

        return $image === null
            ? asset('images/urun-yok.svg')
            : url($image->hasGeneratedConversion('thumb') ? $image->getUrl('thumb') : $image->getUrl());
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->useFallbackUrl('/images/urun-yok.svg')
            ->useFallbackUrl('/images/urun-yok.svg', 'thumb')
            ->useFallbackUrl('/images/urun-yok.svg', 'large');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->queued()->fit(Fit::Crop, 400, 400)->format('webp');
        $this->addMediaConversion('large')->queued()->fit(Fit::Max, 1000, 1000)->format('webp');
    }
}
