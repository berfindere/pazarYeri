<?php

namespace App\Http\Controllers;

use App\Enums\SubOrderStatus;
use App\Services\Reports\SellerEarnings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SellerDashboardController extends Controller
{
    public function __invoke(Request $request, SellerEarnings $earnings): View
    {
        $seller = $request->user()->seller()->withCount('products')->firstOrFail();

        return view('seller.dashboard', [
            'seller' => $seller,
            'pendingOrders' => $seller->subOrders()->where('status', SubOrderStatus::Pending)->count(),
            'total' => $earnings->total($seller),
            'thisMonth' => $earnings->forMonth($seller, now()),
            'payouts' => $seller->payouts()->orderByDesc('period')->limit(12)->get(),
        ]);
    }
}
