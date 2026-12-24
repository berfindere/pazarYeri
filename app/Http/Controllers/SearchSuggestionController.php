<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use App\Services\ProductSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Arama kutusuna yazarken çıkan öneriler.
 */
class SearchSuggestionController extends Controller
{
    private const MIN_LENGTH = 2;

    public function __invoke(Request $request, ProductSearch $search): JsonResponse
    {
        $term = $request->string('q')->trim()->limit(100, '')->toString();

        if (Str::length($term) < self::MIN_LENGTH) {
            return response()->json([]);
        }

        $term = $search->correct($term);

        $brands = Brand::query()
            ->whereLike('slug', Str::slug($term).'%')
            ->whereHas('products', fn ($products) => $products->visible())
            ->limit(2)
            ->get()
            ->map(fn (Brand $brand): array => [
                'label' => $brand->name,
                'type' => 'Marka',
                'url' => route('search', ['marka' => $brand->slug]),
            ]);

        $products = Product::query()
            ->visible()
            ->matching($term)
            ->orderByRelevance($term)
            ->orderBy('name')
            ->limit(6)
            ->get()
            ->map(fn (Product $product): array => [
                'label' => $product->name,
                'type' => 'Ürün',
                'url' => route('products.show', $product),
            ]);

        return response()->json([...$brands, ...$products]);
    }
}
