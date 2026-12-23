<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Cart\CartLine;
use App\Support\Cart\CartSummary;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Üyenin veya misafirin sepeti. Misafir sepeti oturumdaki anahtarla bulunur.
 */
class CartService
{
    private const SESSION_KEY = 'cart_token';

    public function __construct(
        private readonly CartCalculator $calculator,
        private readonly CouponValidator $couponValidator,
    ) {}

    /**
     * Var olan sepet; henüz ürün eklenmediyse null.
     */
    public function current(): ?Cart
    {
        if (Auth::check()) {
            return Cart::query()->where('user_id', Auth::id())->first();
        }

        $token = $this->guestToken();

        return $token === null ? null : Cart::query()->where('session_id', $token)->first();
    }

    public function count(): int
    {
        return (int) $this->current()?->items()->sum('quantity');
    }

    /**
     * @throws ValidationException ürün satışta değilse veya stok yetmiyorsa
     */
    public function add(ProductVariant $variant, int $quantity = 1): void
    {
        if (! $variant->product->isVisible()) {
            throw ValidationException::withMessages(['cart' => 'Bu ürün artık satışta değil.']);
        }

        DB::transaction(function () use ($variant, $quantity): void {
            $item = $this->currentOrCreate()->items()->firstOrNew(['variant_id' => $variant->id], ['quantity' => 0]);

            $this->saveQuantity($item, $item->quantity + $quantity, $variant->stock);
        });
    }

    /**
     * @throws ValidationException stok yetmiyorsa
     */
    public function setQuantity(int $itemId, int $quantity): void
    {
        $item = $this->findItem($itemId);

        $quantity < 1
            ? $item->delete()
            : $this->saveQuantity($item, $quantity, $item->variant->stock);
    }

    public function remove(int $itemId): void
    {
        $this->findItem($itemId)->delete();
    }

    /**
     * Stoku azalan ürünlerin adedini stoğa indirir.
     *
     * @return array<int, string> adedi değişen ürünlerin adları
     */
    public function syncWithStock(): array
    {
        $changed = [];

        foreach ($this->loadItems($this->current()) as $item) {
            if ($item->isAvailable() && $item->quantity > $item->variant->stock) {
                $item->update(['quantity' => $item->variant->stock]);
                $changed[] = $item->variant->product->name;
            }
        }

        return $changed;
    }

    /**
     * @throws ValidationException kupon kullanılamıyorsa
     */
    public function applyCoupon(string $code): void
    {
        $coupon = Coupon::query()->where('code', Str::upper(trim($code)))->first();

        $error = $coupon === null
            ? 'Böyle bir kupon bulunamadı.'
            : $this->couponValidator->rejectionReason($coupon, $this->summary()->totals->subtotal);

        if ($error !== null) {
            throw ValidationException::withMessages(['couponCode' => $error]);
        }

        $this->currentOrCreate()->update(['coupon_id' => $coupon->id]);
    }

    public function removeCoupon(): void
    {
        $this->current()?->update(['coupon_id' => null]);
    }

    public function summary(): CartSummary
    {
        $cart = $this->current();
        [$available, $unavailable] = $this->loadItems($cart)->partition(fn (CartItem $item): bool => $item->isAvailable());

        $lines = $available->map(fn (CartItem $item): CartLine => new CartLine(
            sellerId: $item->variant->product->seller_id,
            unitPrice: Money::toKurus($item->variant->currentPrice()),
            quantity: $item->quantity,
        ));

        $coupon = $cart?->coupon;
        $error = $coupon === null ? null : $this->couponValidator->rejectionReason($coupon, $lines->sum(fn (CartLine $line): int => $line->total()));

        return new CartSummary(
            items: $available->values(),
            unavailable: $unavailable->values(),
            totals: $this->calculator->calculate($lines, $error === null ? $coupon : null),
            coupon: $coupon,
            couponError: $error,
        );
    }

    /**
     * Giriş yapınca misafir sepetini üyenin sepetine ekler.
     */
    public function mergeGuestCartInto(User $user): void
    {
        $token = $this->guestToken();
        $guestCart = $token === null ? null : Cart::query()->where('session_id', $token)->first();

        if ($guestCart === null) {
            return;
        }

        DB::transaction(function () use ($guestCart, $user): void {
            $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

            foreach ($guestCart->items()->with('variant')->get() as $guestItem) {
                $item = $cart->items()->firstOrNew(['variant_id' => $guestItem->variant_id], ['quantity' => 0]);
                $item->quantity = max(1, min($item->quantity + $guestItem->quantity, $guestItem->variant->stock));
                $item->save();
            }

            $cart->update(['coupon_id' => $guestCart->coupon_id ?? $cart->coupon_id]);
            $guestCart->delete();
        });

        session()->forget(self::SESSION_KEY);
    }

    private function currentOrCreate(): Cart
    {
        if (Auth::check()) {
            return Cart::query()->firstOrCreate(['user_id' => Auth::id()]);
        }

        $token = $this->guestToken() ?? Str::random(40);
        session()->put(self::SESSION_KEY, $token);

        return Cart::query()->firstOrCreate(['session_id' => $token]);
    }

    private function guestToken(): ?string
    {
        return session()->get(self::SESSION_KEY);
    }

    /**
     * Yalnızca kendi sepetindeki satır bulunur; başkasının satır numarası 404 verir.
     */
    private function findItem(int $itemId): CartItem
    {
        return CartItem::query()->where('cart_id', $this->current()?->id)->with('variant')->findOrFail($itemId);
    }

    private function saveQuantity(CartItem $item, int $quantity, int $stock): void
    {
        if ($quantity > $stock) {
            throw ValidationException::withMessages([
                'cart' => $stock === 0 ? 'Bu ürün tükendi.' : "Stokta yalnızca {$stock} adet var.",
            ]);
        }

        $item->quantity = max(1, $quantity);
        $item->save();
    }

    /**
     * @return Collection<int, CartItem>
     */
    private function loadItems(?Cart $cart): Collection
    {
        return CartItem::query()
            ->where('cart_id', $cart?->id)
            ->with(['variant.product.seller', 'variant.product.category', 'variant.product.media'])
            ->orderBy('id')
            ->get();
    }
}
