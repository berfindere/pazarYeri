<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SellerDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('seller.dashboard', [
            'seller' => $request->user()->seller()->withCount('products')->firstOrFail(),
        ]);
    }
}
