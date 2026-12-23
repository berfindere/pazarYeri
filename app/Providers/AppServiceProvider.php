<?php

namespace App\Providers;

use App\Http\Middleware\EnsureSellerIsApproved;
use App\Services\CartCalculator;
use App\Services\FavoriteService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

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
