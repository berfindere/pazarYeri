<?php

use App\Models\Seller;
use App\Models\User;

test('ziyaretçi giriş sayfasına yönlendirilir', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('kullanıcı rolüne ait panele yönlendirilir', function (Closure $user, string $route) {
    $this->actingAs($user())->get(route('dashboard'))->assertRedirect(route($route));
})->with([
    'admin' => [fn () => User::factory()->admin()->create(), 'filament.admin.pages.dashboard'],
    'onaylı satıcı' => [fn () => Seller::factory()->create()->user, 'seller.dashboard'],
    'başvurusu bekleyen satıcı' => [fn () => Seller::factory()->pending()->create()->user, 'account.dashboard'],
    'müşteri' => [fn () => User::factory()->customer()->create(), 'account.dashboard'],
]);
