<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Models\Hosting;
use App\Models\Order;
use App\Notifications\VesselhostNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminInvoiceController
{
    public function hostingRenewal(Request $request, Hosting $hosting)
    {
        abort_unless($hosting->user && $hosting->user->role === 'customer', 404);

        $data = $request->validate([
            'months' => ['required', 'integer', 'min:1', 'max:36'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->createRenewalOrder(
            $hosting->user,
            strtoupper($data['currency']),
            (float) $data['amount'],
            'hosting_renewal',
            'Hosting renewal · ' . ($hosting->domain ?: $hosting->username),
            (string) ($hosting->domain ?: $hosting->username),
            (int) $data['months'],
            [
                'hosting_id' => $hosting->id,
                'months' => (int) $data['months'],
                'server_hostname' => $hosting->server_hostname,
                'username' => $hosting->username,
                'admin_note' => $data['note'] ?? null,
            ]
        );

        $hosting->user->notify(new VesselhostNotification(
            'Hosting renewal invoice created',
            'A renewal invoice for ' . ($hosting->domain ?: 'your hosting account') . ' has been added to your billing account.',
            '/dashboard/orders',
            'invoice_created',
            'in_app'
        ));

        return redirect()->route('admin.orders')->with('status', 'Hosting renewal invoice ' . $order->number . ' created.');
    }

    public function domainRenewal(Request $request, Domain $domain)
    {
        abort_unless($domain->user && $domain->user->role === 'customer', 404);

        $data = $request->validate([
            'years' => ['required', 'integer', 'min:1', 'max:10'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->createRenewalOrder(
            $domain->user,
            strtoupper($data['currency']),
            (float) $data['amount'],
            'domain_renewal',
            'Domain renewal · ' . $domain->domain,
            $domain->domain,
            (int) $data['years'],
            [
                'domain_id' => $domain->id,
                'years' => (int) $data['years'],
                'reseller_order_id' => $domain->reseller_order_id,
                'ownership_source' => $domain->ownership_source,
                'admin_note' => $data['note'] ?? null,
            ]
        );

        $domain->user->notify(new VesselhostNotification(
            'Domain renewal invoice created',
            'A renewal invoice for ' . $domain->domain . ' has been added to your billing account.',
            '/dashboard/orders',
            'invoice_created',
            'in_app'
        ));

        return redirect()->route('admin.orders')->with('status', 'Domain renewal invoice ' . $order->number . ' created.');
    }

    public function confirmDomainRenewal(Request $request, Order $order)
    {
        abort_unless($order->status === 'paid', 422, 'Only paid invoices can be completed.');
        $item = $order->items()->where('type', 'domain_renewal')->firstOrFail();
        $meta = $item->meta ?? [];
        $domain = Domain::whereKey($meta['domain_id'] ?? null)
            ->where('user_id', $order->user_id)
            ->firstOrFail();

        $data = $request->validate([
            'expiry_date' => ['required', 'date', 'after:today'],
        ]);

        DB::transaction(function () use ($order, $domain, $data) {
            $domain->update(['expiry_date' => $data['expiry_date']]);
            $order->update([
                'provisioning_status' => 'completed',
                'provisioning_error' => null,
            ]);
        });

        $domain->user?->notify(new VesselhostNotification(
            'Domain renewal completed',
            'The renewal for ' . $domain->domain . ' has been completed. Your updated expiry date is ' . $data['expiry_date'] . '.',
            '/dashboard/domains',
            'domain_renewed',
            'in_app'
        ));

        return back()->with('status', 'Domain renewal marked complete and expiry date updated.');
    }

    private function createRenewalOrder(
        $customer,
        string $currency,
        float $amount,
        string $itemType,
        string $description,
        string $reference,
        int $period,
        array $meta
    ): Order {
        return DB::transaction(function () use ($customer, $currency, $amount, $itemType, $description, $reference, $period, $meta) {
            $order = $customer->orders()->create([
                // Orders use UUID primary keys; generate one for admin-created renewal invoices too.
                'id' => (string) Str::uuid(),
                'number' => 'VH-' . strtoupper(Str::random(10)),
                'status' => 'pending',
                'provisioning_status' => 'not_started',
                'currency' => $currency,
                'subtotal' => $amount,
                'tax' => 0,
                'total' => $amount,
            ]);

            $order->items()->create([
                'type' => $itemType,
                'description' => $description . ' (' . $period . ($itemType === 'domain_renewal' ? ' year' : ' month') . ($period === 1 ? '' : 's') . ')',
                'reference' => $reference,
                'quantity' => $period,
                'unit_price' => $amount / $period,
                'total' => $amount,
                'meta' => $meta,
            ]);

            return $order;
        });
    }
}
