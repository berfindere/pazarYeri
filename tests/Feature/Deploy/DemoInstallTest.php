<?php

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;

test('demo hesapların şifresi ayardan gelir', function () {
    config(['shop.demo_password' => 'gizli-demo-1']);

    $this->seed(UserSeeder::class);

    foreach (['admin@example.com', 'satici1@example.com', 'musteri1@example.com'] as $email) {
        expect(Hash::check('gizli-demo-1', User::query()->where('email', $email)->sole()->password))->toBeTrue();
    }
});

test('kayıt varsa örnek veri yüklenmez', function () {
    User::factory()->create();

    $this->artisan('demo:install')->assertSuccessful();

    expect(User::query()->count())->toBe(1);
});

test('canlıda demo şifresi verilmezse kurulum durur', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['shop.demo_password' => null]);

    $this->artisan('demo:install')->assertFailed();

    expect(User::query()->count())->toBe(0);
});

test('e-posta doğrulaması kapatılınca yeni üye hemen alışveriş yapabilir', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->get('/hesabim/siparislerim')->assertRedirect(route('verification.notice'));

    config(['shop.email_verification' => false]);

    $this->actingAs($user)->get('/hesabim/siparislerim')->assertOk();
});
