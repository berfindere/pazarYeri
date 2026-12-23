<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\FavoriteService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.favorites', [
            'products' => $request->user()->favorites()
                ->visible()
                ->forListing()
                ->orderByPivot('created_at', 'desc')
                ->paginate(24),
        ]);
    }

    public function toggle(Request $request, Product $product, FavoriteService $favorites): JsonResponse
    {
        return response()->json(['favorite' => $favorites->toggle($request->user(), $product)]);
    }
}
