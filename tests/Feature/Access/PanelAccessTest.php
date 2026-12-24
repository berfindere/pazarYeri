<?php

use App\Models\Seller;
use App\Models\User;

test('ziyaretçi panellerde giriş sayfasına yönlendirilir', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with(['/admin', '/satici', '/hesabim']);

test('müşteri yönetim ve satıcı panellerinde 403 alır', function (string $url) {
    $this->actingAs(User::factory()->customer()->create())
        ->get($url)
        ->assertForbidden()
        ->assertSee('Bu sayfaya erişim yetkiniz yok');
})->with(['/admin', '/admin/kategoriler', '/admin/siparisler', '/satici']);

test('satıcı yönetim panelinde 403 alır', function () {
    $this->actingAs(Seller::factory()->create()->user)->get('/admin')->assertForbidden();
});

test('admin yönetim panelini açar', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
});

test('onaylı satıcı kendi panelini açar', function () {
    $seller = Seller::factory()->create();

    $this->actingAs($seller->user)->get('/satici')->assertOk()->assertSee($seller->store_name);
});

test('onaylanmamış satıcı paneli açamaz', function (string $state) {
    $this->actingAs(Seller::factory()->{$state}()->create()->user)
        ->get('/satici')
        ->assertForbidden()
        ->assertSee('mağaza başvurunuz onaylandığında açılır');
})->with(['pending', 'rejected']);

test('e-postasını doğrulamayan kullanıcı doğrulama sayfasına yönlendirilir', function () {
    $this->actingAs(User::factory()->unverified()->customer()->create())
        ->get('/hesabim')
        ->assertRedirect(route('verification.notice'));
});
