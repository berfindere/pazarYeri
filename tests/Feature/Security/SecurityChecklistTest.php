<?php

use App\Enums\UserRole;
use App\Livewire\Seller\ProductEditor;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('CSRF: jetonsuz form isteği reddedilir, yalnızca iyzico dönüş adresi muaftır', function () {
    $unprotected = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => in_array('POST', $route->methods(), true) && ! str_starts_with($route->uri(), 'api/'))
        ->reject(fn ($route): bool => in_array(PreventRequestForgery::class, Route::gatherRouteMiddleware($route), true))
        ->map(fn ($route): string => $route->uri())->values()->all();

    expect($unprotected)->toBe(['odeme/donus']);
});

test('XSS: ürün adı, açıklama ve yorumdaki HTML çalışmaz', function () {
    $script = '<script>alert(1)</script>';
    $product = Product::factory()->has(ProductVariant::factory(), 'variants')->create(['name' => "Kupa {$script}", 'description' => $script]);
    Review::factory()->for($product)->create(['comment' => $script, 'is_approved' => true]);

    foreach ([route('products.show', $product), route('home'), '/arama?q='.urlencode($script)] as $url) {
        $this->get($url)->assertOk()->assertDontSee($script, false);
    }
});

test('SQL injection: arama ve filtreler sorguyu bozmaz', function () {
    Product::factory()->has(ProductVariant::factory(), 'variants')->create(['name' => 'Seramik Kupa']);

    foreach (["' OR 1=1 --", "'; DROP TABLE products; --", '%'] as $attack) {
        $this->get('/arama?q='.urlencode($attack))->assertOk()->assertDontSee('Seramik Kupa');
        $this->getJson('/api/v1/products?category='.urlencode($attack))->assertOk()->assertJsonCount(0, 'data');
    }

    expect(Product::query()->count())->toBe(1);
});

test('mass assignment: rol, ödeme durumu ve satıcı onayı formdan değiştirilemez', function () {
    $this->post('/register', [
        'name' => 'Ayşe Yılmaz', 'email' => 'ayse@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        'role' => 'admin', 'roles' => ['admin'], 'email_verified_at' => now()->toDateTimeString(),
    ]);
    $user = User::query()->where('email', 'ayse@example.com')->sole();

    expect($user->hasRole(UserRole::Admin))->toBeFalse()
        ->and($user->email_verified_at)->toBeNull();
});

test('dosya yükleme: PHP dosyası ve 2 MB üstü görsel reddedilir', function (UploadedFile $file) {
    Storage::fake('public');
    $seller = Seller::factory()->create();

    Livewire::actingAs($seller->user)->test(ProductEditor::class)
        ->set('images', [$file])
        ->assertHasErrors('images.0');
})->with([
    'php' => fn () => UploadedFile::fake()->createWithContent('kabuk.php', '<?php echo 1;'),
    'jpg görünümlü php' => fn () => UploadedFile::fake()->createWithContent('kabuk.jpg', '<?php echo 1;'),
    'büyük görsel' => fn () => UploadedFile::fake()->image('buyuk.jpg')->size(3000),
]);

test('giriş denemeleri sınırlanır', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $_) {
        $this->post('/login', ['email' => $user->email, 'password' => 'yanlis']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
    $this->assertGuest();
});

test('güvenlik başlıkları her sayfada gönderilir', function () {
    $this->get('/')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeaderMissing('Strict-Transport-Security');
});

test('vekil sunucu arkasında adresler https olur', function () {
    $this->get('/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'algotur.example'])
        ->assertOk()->assertSee('https://algotur.example/', false)->assertHeader('Strict-Transport-Security');
});
