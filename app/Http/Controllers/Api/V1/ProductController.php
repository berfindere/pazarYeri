<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListProductsRequest;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductSearch;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(ListProductsRequest $request, ProductSearch $search): AnonymousResourceCollection
    {
        $term = $request->string('q')->trim()->toString();

        return ProductResource::collection(
            Product::query()
                ->visible()
                ->forListing()
                ->when($term !== '', fn ($query) => $search->apply($query, $term))
                ->tap($request->filters()->apply(...))
                ->tap($request->sort()->apply(...))
                ->paginate($request->integer('per_page', 24))
                ->withQueryString()
        );
    }

    public function show(Product $product): ProductDetailResource
    {
        abort_unless($product->isVisible(), 404);

        return new ProductDetailResource($product->load(['brand', 'seller', 'category', 'variants', 'media'])->loadApprovedReviewStats());
    }
}
