<?php

namespace App\Http\Controllers;

use App\Services\StorefrontCache;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(StorefrontCache $cache): View
    {
        return view('storefront.home', [
            ...$cache->home(),
            'categories' => $cache->categoryTree(),
        ]);
    }
}
