<?php

namespace App\Providers;

use App\Contracts\Registrar;
use App\Models\Deployment;
use App\Models\DeploymentProject;
use App\Models\Domain;
use App\Models\Hosting;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\User;
use App\Observers\PlatformActivityObserver;
use App\Services\ActivityLogger;
use App\Services\ResellerClubRegistrar;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Registrar::class, ResellerClubRegistrar::class);
    }

    public function boot(): void
    {
        Order::observe(PlatformActivityObserver::class);
        Hosting::observe(PlatformActivityObserver::class);
        Domain::observe(PlatformActivityObserver::class);
        SupportTicket::observe(PlatformActivityObserver::class);
        User::observe(PlatformActivityObserver::class);
        Deployment::observe(PlatformActivityObserver::class);
        DeploymentProject::observe(PlatformActivityObserver::class);

        Queue::failing(function (JobFailed $event): void {
            $jobName = method_exists($event->job, 'resolveName')
                ? $event->job->resolveName()
                : $event->job->getName();

            app(ActivityLogger::class)->logFailedJob(
                $event->connectionName,
                $jobName,
                $event->exception
            );
        });
    }
}
