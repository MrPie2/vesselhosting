<?php

namespace App\Providers;

use App\Contracts\Registrar;
use App\Models\Deployment;
use App\Models\DeploymentProject;
use App\Models\DnsRecord;
use App\Models\DomainPrice;
use App\Models\GithubConnection;
use App\Models\OrderItem;
use App\Models\Plan;
use App\Models\ResourceAsset;
use App\Models\HostingPlan;
use App\Models\Domain;
use App\Models\Hosting;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Observers\PlatformActivityObserver;
use App\Services\ActivityLogger;
use App\Services\ResellerClubRegistrar;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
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
        SupportTicketMessage::observe(PlatformActivityObserver::class);
        User::observe(PlatformActivityObserver::class);
        Deployment::observe(PlatformActivityObserver::class);
        DeploymentProject::observe(PlatformActivityObserver::class);
        DnsRecord::observe(PlatformActivityObserver::class);
        OrderItem::observe(PlatformActivityObserver::class);
        ResourceAsset::observe(PlatformActivityObserver::class);
        Plan::observe(PlatformActivityObserver::class);
        HostingPlan::observe(PlatformActivityObserver::class);
        DomainPrice::observe(PlatformActivityObserver::class);
        GithubConnection::observe(PlatformActivityObserver::class);

        Event::listen(Verified::class, function (Verified $event): void {
            app(ActivityLogger::class)->log(
                'auth.email_verified',
                'authentication',
                'Customer email address verified: ' . $event->user->email,
                $event->user,
                'success',
                ['email' => $event->user->email],
                $event->user->id
            );
        });

        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            app(ActivityLogger::class)->log(
                'auth.password_reset',
                'authentication',
                'Password reset completed for ' . $event->user->email,
                $event->user,
                'success',
                ['email' => $event->user->email],
                $event->user->id
            );
        });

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
