<?php

namespace App\Jobs;

use App\Models\Domain;
use App\Models\OrderItem;
use App\Services\ResellerClubDomainService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProvisionDomain implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $orderItemId)
    {
    }

    public function handle(ResellerClubDomainService $domainService): void
    {
        $item = OrderItem::with('order')->find($this->orderItemId);
        if (!$item || !$item->order || $item->order->status !== 'paid' || $item->type !== 'domain') {
            return;
        }

        $meta = $item->meta ?? [];
        $domainName = strtolower(trim((string) ($meta['domain'] ?? $item->reference ?? '')));
        if ($domainName === '') {
            return;
        }

        $option = $meta['domain_option'] ?? 'register';
        $domain = Domain::firstOrCreate(
            ['user_id' => $item->order->user_id, 'domain' => $domainName],
            ['status' => 'pending', 'ownership_source' => 'unknown', 'registration_status' => 'unknown']
        );

        $domain->forceFill(['registration_order_item_id' => $item->getKey()])->save();
        app(\App\Services\ActivityLogger::class)->log('domain.provisioning.started', 'provisioning', 'Domain fulfilment started for ' . $domainName, $domain, 'info', ['order_number' => $item->order->number, 'domain_option' => $option], $item->order->user_id);

        if ($option === 'register' && $domain->registration_status === 'registered' && $domain->reseller_order_id) {
            return;
        }

        if ($option === 'existing') {
            $domain->forceFill([
                'ownership_source' => 'external',
                'registration_status' => 'not_required',
                'registration_error' => null,
            ])->save();
            return;
        }

        if ($option === 'transfer') {
            $domain->forceFill([
                'ownership_source' => 'external',
                'registration_status' => 'transfer_requires_action',
                'registration_error' => null,
            ])->save();
            return;
        }

        $domain->forceFill([
            'ownership_source' => 'vesselhost',
            'registration_status' => 'processing',
            'registration_error' => null,
            'registration_attempts' => ((int) $domain->registration_attempts) + 1,
            'last_registration_attempt_at' => now(),
        ])->save();

        try {
            $domainService->register(
                $domain,
                max(1, (int) ($meta['years'] ?? 1)),
                (array) ($meta['registrant'] ?? [])
            );

            $domain->refresh()->forceFill([
                'ownership_source' => 'vesselhost',
                'registration_status' => 'registered',
                'registration_error' => null,
            ])->save();
            app(\App\Services\ActivityLogger::class)->log('domain.registration.completed', 'provisioning', 'Domain registered successfully: ' . $domainName, $domain, 'success', ['order_number' => $item->order->number], $item->order->user_id);
        } catch (Throwable $e) {
            report($e);
            $domain->forceFill([
                'ownership_source' => 'vesselhost',
                'registration_status' => 'failed',
                'registration_error' => $e->getMessage(),
            ])->save();
            app(\App\Services\ActivityLogger::class)->log('domain.registration.failed', 'provisioning', 'Domain registration failed for ' . $domainName . ': ' . $e->getMessage(), $domain, 'failed', ['order_number' => $item->order->number, 'error' => $e->getMessage()], $item->order->user_id);
        }
    }
}
