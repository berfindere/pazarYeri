<?php

namespace App\Http\Controllers;

use App\Enums\ProductSort;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    private const PRODUCTS_PER_BLOCK = 8;

    public function __invoke(): View
    {
        return view('storefront.home', [
            'banners' => Banner::query()->where('is_active', true)->orderBy('sort')->get(),
            'categories' => Category::query()->roots()->withCount('children')->get(),
            'bestSellers' => Product::query()->visible()->forListing()->bestSelling()->limit(self::PRODUCTS_PER_BLOCK)->get(),
            'newArrivals' => Product::query()->visible()->forListing()->tap(ProductSort::Newest->apply(...))->limit(self::PRODUCTS_PER_BLOCK)->get(),
        ]);
    }
}
