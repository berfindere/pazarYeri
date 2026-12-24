<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AddCartItemRequest;
use App\Http\Requests\Api\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;

/**
 * Üyenin web sitesiyle ortak sepeti.
 */
class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function show(): CartResource
    {
        return $this->cartResource();
    }

    public function store(AddCartItemRequest $request): JsonResponse
    {
        $this->cart->add(
            ProductVariant::query()->with('product.seller')->findOrFail($request->integer('variant_id')),
            $request->integer('quantity', 1),
        );

        return $this->cartResource()->response()->setStatusCode(201);
    }

    public function update(UpdateCartItemRequest $request, int $item): CartResource
    {
        $this->cart->setQuantity($item, $request->integer('quantity'));

        return $this->cartResource();
    }

    public function destroy(int $item): CartResource
    {
        $this->cart->remove($item);

        return $this->cartResource();
    }

    private function cartResource(): CartResource
    {
        return new CartResource($this->cart->summary());
    }
}
