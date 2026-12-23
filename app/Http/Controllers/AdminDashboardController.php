<?php

namespace App\Http\Controllers;

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'Müşteri' => User::role(UserRole::Customer)->count(),
                'Onaylı satıcı' => Seller::query()->where('status', SellerStatus::Approved)->count(),
                'Bekleyen başvuru' => Seller::query()->where('status', SellerStatus::Pending)->count(),
                'Kategori' => Category::query()->count(),
                'Ürün' => Product::query()->count(),
            ],
        ]);
    }
}
