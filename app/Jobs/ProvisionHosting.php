<?php

namespace App\Jobs;

use App\Models\Domain;
use App\Models\Hosting;
use App\Models\Order;
use App\Services\CreateAccountService;
use App\Services\ResellerClubDomainService;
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

    public function handle(
        CreateAccountService $createAccountService,
        ResellerClubDomainService $domainService
    ): void {
        $order = Order::with(['items', 'user'])->find($this->orderId);
        if (!$order || $order->status !== 'paid') return;

        $order->update([
            'provisioning_status' => 'provisioning',
            'provisioning_error' => null,
        ]);

        $domainErrors = [];
        $requiresTransfer = false;

        // Domain registration is independent: a registrar failure is recorded
        // against that domain item but must never prevent WHM provisioning.
        foreach ($order->items->where('type', 'domain') as $domainItem) {
            $meta = $domainItem->meta ?? [];
            $domainName = strtolower(trim((string) ($meta['domain'] ?? $domainItem->reference)));
            $option = $meta['domain_option'] ?? 'register';

            try {
                if ($domainName === '') {
                    throw new \RuntimeException('The paid domain order item has no domain name.');
                }

                $domain = Domain::firstOrCreate(
                    ['user_id' => $order->user_id, 'domain' => $domainName],
                    ['status' => 'pending']
                );

                if ($option === 'register') {
                    if ($domain->status !== 'active') {
                        $domainService->register(
                            $domain,
                            max(1, (int) ($meta['years'] ?? 1)),
                            (array) ($meta['registrant'] ?? [])
                        );
                    }
                } elseif ($option === 'transfer') {
                    $requiresTransfer = true;
                    if ($domain->status !== 'active') {
                        $domain->update(['status' => 'pending_transfer']);
                    }
                }

                unset($meta['registration_error'], $meta['registration_attempted_at']);
                $domainItem->update(['meta' => $meta]);
            } catch (Throwable $e) {
                report($e);
                $message = $domainName !== '' ? $domainName . ': ' . $e->getMessage() : $e->getMessage();
                $domainErrors[] = $message;
                $meta['registration_error'] = $e->getMessage();
                $meta['registration_attempted_at'] = now()->toDateTimeString();
                $domainItem->update(['meta' => $meta]);
            }
        }

        $hostingItem = $order->items->firstWhere('type', 'hosting');
        if (!$hostingItem) {
            $this->finishOrder($order, $domainErrors, $requiresTransfer);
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
                ['status' => ($meta['domain_option'] ?? 'existing') === 'existing' ? 'external' : 'pending']
            );

            $hosting = Hosting::where('user_id', $order->user_id)
                ->where('domain', $hostingDomain)
                ->first();

            if ($hosting && $hosting->status === 'active' && $hosting->provisioning_status === 'completed') {
                // The hosting account is already provisioned; do not create it twice.
                $this->finishOrder(
                    $order,
                    $domainErrors,
                    $requiresTransfer || ($meta['domain_option'] ?? 'existing') === 'transfer'
                );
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

            $hosting->update([
                'status' => 'active',
                'provisioning_status' => 'completed',
                'provisioning_error' => null,
            ]);

            // WHM succeeded (or hosting already existed). Preserve any domain
            // registration failures so the admin can retry only the incomplete
            // part; the hosting row is retained throughout the process.
            $this->finishOrder(
                $order,
                $domainErrors,
                $requiresTransfer || ($meta['domain_option'] ?? 'existing') === 'transfer'
            );
        } catch (Throwable $e) {
            report($e);
            if ($hosting) {
                $hosting->update([
                    'status' => 'failed',
                    'provisioning_status' => 'failed',
                    'provisioning_error' => $e->getMessage(),
                ]);
            }

            $errors = array_merge($domainErrors, ['WHM hosting for ' . $hostingDomain . ': ' . $e->getMessage()]);
            $order->update([
                'provisioning_status' => 'failed',
                'provisioning_error' => implode("\n", $errors),
            ]);
            throw $e;
        }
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

    private function finishOrder(Order $order, array $domainErrors, bool $requiresTransfer): void
    {
        $order->update([
            'provisioning_status' => !empty($domainErrors)
                ? 'failed'
                : ($requiresTransfer ? 'awaiting_domain' : 'completed'),
            'provisioning_error' => !empty($domainErrors) ? implode("\n", $domainErrors) : null,
        ]);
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
