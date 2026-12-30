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
        SupportTicket::observe(PlatformActivityObserver::class);\n        User::observe(PlatformActivityObserver::class);\n\n        Queue::failing(function (JobFailed $event): void {\n            $jobName = method_exists($event->job, 'resolveName')\n                ? $event->job->resolveName()\n                : $event->job->getName();\n\n            app(ActivityLogger::class)->logFailedJob(\n                $event->connectionName,\n                $jobName,\n                $event->exception\n            );\n        });
    }
}
