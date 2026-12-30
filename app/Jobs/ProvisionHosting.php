<?php

namespace App\Jobs;

use App\Models\Domain;
use App\Models\Hosting;
use App\Models\Order;
use App\Notifications\VesselhostNotification;
use App\Services\CreateAccountService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProvisionHosting implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int|string $orderId)
    {
    }

    public function handle(CreateAccountService $createAccountService): void {
        $order = Order::with(['items', 'user'])->find($this->orderId);
        if (!$order || $order->status !== 'paid') return;

        app(\App\Services\ActivityLogger::class)->log('hosting.provisioning.started', 'provisioning', 'Hosting provisioning started for order ' . $order->number, $order, 'info', ['order_number' => $order->number], $order->user_id);

        $order->update([
            'provisioning_status' => 'provisioning',
            'provisioning_error' => null,
        ]);

        // Renewal invoices are handled separately from new WHM account creation.
        $hostingRenewalItem = $order->items->firstWhere('type', 'hosting_renewal');
        if ($hostingRenewalItem) {
            $meta = $hostingRenewalItem->meta ?? [];
            $hosting = Hosting::whereKey($meta['hosting_id'] ?? null)
                ->where('user_id', $order->user_id)
                ->first();

            if (!$hosting) {
                $order->update([
                    'provisioning_status' => 'failed',
                    'provisioning_error' => 'The hosting account linked to this renewal invoice could not be found.',
                ]);
                throw new \RuntimeException('The hosting account linked to this renewal invoice could not be found.');
            }

            $months = max(1, (int) ($meta['months'] ?? $hostingRenewalItem->quantity ?? 1));
            $renewalBase = $hosting->expiry_date && $hosting->expiry_date->isFuture()
                ? $hosting->expiry_date->copy()
                : now();
            $hosting->update(['expiry_date' => $renewalBase->addMonths($months)]);

            $order->update(['provisioning_status' => 'completed', 'provisioning_error' => null]);
            $this->notifyCustomer(
                $order,
                'Hosting renewal payment received',
                'Your hosting renewal for ' . ($hosting->domain ?: $hosting->username) . ' has been applied. The account expiry date has been extended.'
            );
            return;
        }

        $domainRenewalItem = $order->items->firstWhere('type', 'domain_renewal');
        if ($domainRenewalItem) {
            // Do not claim registrar renewal succeeded. The current registrar
            // service only supports registration and domain-management calls.
            // Keep this visible for the admin to complete with the registrar.
            $order->update([
                'provisioning_status' => 'manual_action_required',
                'provisioning_error' => 'Payment received. Registrar renewal must be completed and the domain expiry date updated manually.',
            ]);
            $this->notifyCustomer(
                $order,
                'Domain renewal payment received',
                'We have received payment for your domain renewal. The registrar renewal is being processed by our team.'
            );
            return;
        }

        // Domain registration is deliberately outside hosting provisioning.
        // A customer may own the domain already or register it elsewhere.
        // We only maintain a local domain record so WHM hosting can be linked to it.

        $hostingItem = $order->items->firstWhere('type', 'hosting');
        if (!$hostingItem) {
            // Domain-only orders have their own independent domain workflow.
            $order->update(['provisioning_status' => 'completed', 'provisioning_error' => null]);
            $this->notifyCustomer($order, 'Hosting order completed', 'Your order ' . $order->number . ' has been completed.');
            return;
        }

        $hostingDomain = strtolower(trim((string) $hostingItem->reference));
        $meta = $hostingItem->meta ?? [];
        $months = max(1, (int) ($meta['billing_cycle'] ?? 1));
        $hosting = null;

        try {
            if ($hostingDomain === '') {
                throw new \RuntimeException('The paid hosting order item has no domain name.');
            }

            $domain = Domain::firstOrCreate(
                ['user_id' => $order->user_id, 'domain' => $hostingDomain],
                [
                    'status' => 'external',
                    'ownership_source' => ($meta['domain_option'] ?? 'existing') === 'existing' ? 'external' : 'unknown',
                    'registration_status' => ($meta['domain_option'] ?? 'existing') === 'existing' ? 'not_required' : 'unknown',
                ]
            );

            if (($meta['domain_option'] ?? 'existing') === 'existing') {
                $domain->forceFill([
                    'ownership_source' => 'external',
                    'registration_status' => 'not_required',
                ])->save();
            }

            $hosting = Hosting::where('user_id', $order->user_id)
                ->where('domain', $hostingDomain)
                ->first();

            if ($hosting && $hosting->status === 'active' && $hosting->provisioning_status === 'completed') {
                // The hosting account is already provisioned; do not create it twice.
                $order->update(['provisioning_status' => 'completed', 'provisioning_error' => null]);
                $this->notifyCustomer($order, 'Hosting is ready', 'Your hosting account for ' . $hostingDomain . ' is already active.');
                return;
            }

            $username = $hosting?->username ?: 'vh' . substr(hash('sha256', $order->number . $hostingDomain), 0, 10);
            $password = $hosting?->password ?: bin2hex(random_bytes(8));
            $whmPackage = $this->resolveWhmPackage($meta);

            // Persist the hosting record before calling WHM. The admin Hosting
            // table can now show the account even if WHM or a later step fails.
            if (!$hosting) {
                $hosting = Hosting::create([
                    'user_id' => $order->user_id,
                    'plan_id' => $whmPackage,
                    'domain' => $hostingDomain,
                    'domain_id' => $domain->id,
                    'username' => $username,
                    'password' => $password,
                    'server_hostname' => config('services.whm.hostname'),
                    'expiry_date' => now()->addMonths($months),
                    'duration' => $months,
                    'status' => 'provisioning',
                    'provisioning_status' => 'provisioning',
                    'provisioning_error' => null,
                ]);
            } else {
                $hosting->update([
                    'plan_id' => $whmPackage,
                    'domain_id' => $domain->id,
                    'username' => $username,
                    'password' => $password,
                    'server_hostname' => config('services.whm.hostname'),
                    'expiry_date' => $hosting->expiry_date ?: now()->addMonths($months),
                    'duration' => $hosting->duration ?: $months,
                    'status' => 'provisioning',
                    'provisioning_status' => 'provisioning',
                    'provisioning_error' => null,
                ]);
            }

            $result = $createAccountService->create([
                'username' => $username,
                'domain' => $hostingDomain,
                'email' => (string) ($order->user?->email ?? ''),
                'domain_id' => $domain->id,
                'password' => $password,
                'plan' => $whmPackage,
            ]);

            $this->assertWhmSuccess($result);

            app(\App\Services\ActivityLogger::class)->log('hosting.provisioning.completed', 'provisioning', 'WHM hosting account created successfully for ' . $hostingDomain, $hosting, 'success', ['order_number' => $order->number, 'domain' => $hostingDomain, 'username' => $username], $order->user_id);

            $hosting->update([
                'status' => 'active',
                'provisioning_status' => 'completed',
                'provisioning_error' => null,
            ]);

            // Hosting completion depends only on WHM. Domain registration,
            // transfer and DNS configuration are separate customer workflows.
            $order->update(['provisioning_status' => 'completed', 'provisioning_error' => null]);
            $this->notifyCustomer($order, 'Your hosting account is ready', 'Your hosting account for ' . $hostingDomain . ' has been provisioned successfully.', '/dashboard/hosting');
        } catch (Throwable $e) {
            report($e);
            if ($hosting) {
                $hosting->update([
                    'status' => 'failed',
                    'provisioning_status' => 'failed',
                    'provisioning_error' => $e->getMessage(),
                ]);
            }

            app(\App\Services\ActivityLogger::class)->log('hosting.provisioning.failed', 'provisioning', 'Hosting provisioning failed for order ' . $order->number . ': ' . $e->getMessage(), $hosting ?: $order, 'failed', ['order_number' => $order->number, 'error' => $e->getMessage()], $order->user_id);

            $order->update([
                'provisioning_status' => 'failed',
                'provisioning_error' => 'WHM hosting for ' . $hostingDomain . ': ' . $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        $order = Order::with('user')->find($this->orderId);
        if (!$order || !$order->user) return;

        $order->user->notify(new VesselhostNotification(
            'Hosting setup needs attention',
            'We could not finish provisioning order ' . $order->number . '. Our team has been alerted and will investigate.',
            '/dashboard/orders',
            'provisioning_failed',
            'in_app'
        ));
    }

    private function notifyCustomer(Order $order, string $title, string $message, string $url = '/dashboard/orders'): void
    {
        $order->user?->notify(new VesselhostNotification($title, $message, $url, 'provisioning', 'in_app'));
    }

    private function resolveWhmPackage(array $meta): string
    {
        // Use the package captured when the customer placed the order.
        // This prevents later plan edits from changing an existing order.
        $snapshot = trim((string) ($meta['cpanel_planid'] ?? ''));
        if ($snapshot !== '') return $snapshot;

        // Older orders did not snapshot the WHM package.
        $plan = !empty($meta['plan_id']) ? \App\Models\Plan::find($meta['plan_id']) : null;
        $package = trim((string) ($plan?->cpanel_planid ?? $plan?->cpanel_package ?? ''));

        // Older orders stored the public display title in cpanel_plan.
        // Never send that title to WHM when a mapped package is now configured.
        if ($package !== '') return $package;

        $legacy = trim((string) ($meta['cpanel_plan'] ?? ''));
        if ($legacy !== '' && $legacy !== trim((string) ($meta['plan_name'] ?? ''))) {
            return $legacy;
        }

        throw new \RuntimeException(
            'No WHM package is configured for this hosting plan. Set the exact cPanel package name under Admin > Hosting plans, then retry.'
        );
    }

    private function assertWhmSuccess(array $result): void
    {
        $metadataResult = data_get($result, 'metadata.result');
        if ($metadataResult !== null && (int) $metadataResult !== 1) {
            throw new \RuntimeException(data_get($result, 'metadata.reason', 'WHM rejected the account creation request.'));
        }

        $apiResult = data_get($result, 'data.result.0');
        if (is_array($apiResult) && isset($apiResult['status']) && (int) $apiResult['status'] !== 1) {
            throw new \RuntimeException($apiResult['statusmsg'] ?? 'WHM could not create the hosting account.');
        }
    }
}
