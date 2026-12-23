<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * İstek boyunca tek örnek kullanılır; listedeki her kart için ayrı sorgu atılmaz.
 */
class FavoriteService
{
    /** @var array<int, int>|null */
    private ?array $productIds = null;

    public function isFavorite(Product $product): bool
    {
        $this->productIds ??= Auth::user()?->favorites()->pluck('products.id')->all() ?? [];

        return in_array($product->id, $this->productIds, true);
    }

    /**
     * @return bool ürün artık favorilerde mi
     */
    public function toggle(User $user, Product $product): bool
    {
        $this->productIds = null;

        return $user->favorites()->toggle($product)['attached'] !== [];
    }
}
