<?php

namespace App\Providers;

use App\Models\Domain;
use App\Models\Hosting;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Observers\PlatformActivityObserver;
use App\Contracts\Registrar;
use App\Services\ResellerClubRegistrar;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(Registrar::class, ResellerClubRegistrar::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Order::observe(PlatformActivityObserver::class);
        Hosting::observe(PlatformActivityObserver::class);
        Domain::observe(PlatformActivityObserver::class);
        SupportTicket::observe(PlatformActivityObserver::class);
    }
}
