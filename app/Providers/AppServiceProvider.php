<?php

namespace App\Providers;

use App\Http\Middleware\EnsureSellerIsApproved;
use App\Payments\IyzicoGateway;
use App\Payments\PaymentGateway;
use App\Payments\SimulatorGateway;
use App\Services\CartCalculator;
use App\Services\FavoriteService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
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

        $this->app->bind(PaymentGateway::class, $this->paymentGateway(...));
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
