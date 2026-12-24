<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.orders.index', [
            'orders' => $request->user()->orders()->with('items')->latest()->latest('id')->paginate(10),
        ]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        return view('account.orders.show', [
            'order' => $order->load(['coupon', 'subOrders.seller', 'subOrders.items.variant.product.media', 'subOrders.items.returnRequest', 'subOrders.items.review']),
        ]);
    }
}
