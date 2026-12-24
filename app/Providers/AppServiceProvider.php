<?php

namespace App\Providers;

use App\Http\Middleware\EnsureSellerIsApproved;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Seller;
use App\Payments\IyzicoGateway;
use App\Payments\PaymentGateway;
use App\Payments\SimulatorGateway;
use App\Services\CartCalculator;
use App\Services\FavoriteService;
use App\Services\ProductSearch;
use App\Services\StorefrontCache;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Iyzipay\ApiResource;
use Livewire\Livewire;
use RuntimeException;
use Spatie\Permission\Middleware\RoleMiddleware;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CartCalculator::class, fn (): CartCalculator => new CartCalculator(
            shippingFee: Money::toKurus(config('shop.shipping.fee')),
            freeShippingFrom: Money::toKurus(config('shop.shipping.free_from')),
        ));

        $this->app->scoped(FavoriteService::class);
        $this->app->scoped(StorefrontCache::class);
        $this->app->scoped(ProductSearch::class);

        $this->app->bind(PaymentGateway::class, $this->paymentGateway(...));
    }

    /**
     * Vitrinde görünen bir kayıt değişince önbellek temizlenir.
     */
    private function clearStorefrontCacheOnChange(): void
    {
        $forgetTree = fn () => app(StorefrontCache::class)->forgetCategoryTree();
        $forgetHome = fn () => app(StorefrontCache::class)->forgetHome();
        $forgetVocabulary = fn () => app(ProductSearch::class)->forgetVocabulary();

        $listeners = [
            Category::class => [$forgetTree],
            Banner::class => [$forgetHome],
            Brand::class => [$forgetVocabulary],
            Product::class => [$forgetHome, $forgetVocabulary],
            Seller::class => [$forgetHome, $forgetVocabulary],
        ];

        foreach ($listeners as $model => $callbacks) {
            foreach ($callbacks as $callback) {
                $model::saved($callback);
                $model::deleted($callback);
            }
        }
    }

    private function configureRateLimits(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        // Şifre denemelerine karşı: aynı e-posta ve adresten dakikada 5 deneme
        RateLimiter::for('api-login', fn (Request $request) => Limit::perMinute(5)->by($request->string('email')->lower().'|'.$request->ip()));
    }

    private function paymentGateway(): PaymentGateway
    {
        if (config('shop.payment.driver') === 'simulator') {
            throw_if($this->app->isProduction(), new RuntimeException('Deneme ödeme ekranı canlı ortamda kullanılamaz.'));

            return new SimulatorGateway;
        }

        return new IyzicoGateway(
            apiKey: (string) config('shop.payment.iyzico.api_key'),
            secretKey: (string) config('shop.payment.iyzico.secret_key'),
            baseUrl: (string) config('shop.payment.iyzico.base_url'),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        $this->clearStorefrontCacheOnChange();
        $this->configureRateLimits();

        ApiResource::setHttpClient(IyzicoGateway::httpClient());

        // Livewire istekleri de sayfanın yetki kontrolünden geçer.
        Livewire::addPersistentMiddleware([
            RoleMiddleware::class,
            EnsureSellerIsApproved::class,
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // N+1 sorgular geliştirme ve testlerde hata verir.
        Model::preventLazyLoading(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
