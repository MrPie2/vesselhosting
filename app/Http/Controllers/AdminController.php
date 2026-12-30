<?php

namespace App\Http\Controllers;

use App\Jobs\ProvisionHosting;
use App\Jobs\ProvisionDomain;
use App\Models\ActivityLog;
use App\Models\Domain;
use App\Models\DomainPrice;
use App\Models\Hosting;
use App\Models\Order;
use App\Models\Plan;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\VesselhostNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminController
{
    public function index()
    {
        $periodStart = now()->startOfMonth()->subMonths(11);
        $monthKeys = collect(range(0, 11))->map(fn ($offset) => $periodStart->copy()->addMonths($offset)->format('Y-m'));
        $monthLabels = $monthKeys->map(fn ($key) => \Carbon\Carbon::createFromFormat('Y-m', $key)->format('M Y'));

        $monthlyOrderCounts = DB::table('orders')
            ->where('created_at', '>=', $periodStart)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month_key, COUNT(*) as aggregate")
            ->groupBy('month_key')
            ->pluck('aggregate', 'month_key');

        // Vesselhost currently stores customer invoices as orders; there is no
        // separate invoices table. Use order totals for invoice value and keep
        // currencies separate so NGN and USD are never added together.
        $monthlyInvoiceTotals = DB::table('orders')
            ->where('created_at', '>=', $periodStart)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month_key, UPPER(currency) as currency, SUM(total) as aggregate")
            ->groupBy('month_key', 'currency')
            ->get();

        $invoiceCurrencies = $monthlyInvoiceTotals->pluck('currency')->filter()->unique()->sort()->values();
        $invoiceSeries = $invoiceCurrencies->map(function ($currency) use ($monthlyInvoiceTotals, $monthKeys) {
            $values = $monthlyInvoiceTotals->where('currency', $currency)->keyBy('month_key');
            return [
                'label' => $currency,
                'data' => $monthKeys->map(fn ($key) => round((float) ($values->get($key)->aggregate ?? 0), 2))->values(),
            ];
        })->values();

        return view('admin.home', [
            'customers' => User::where('role', 'customer')->count(),
            'domains' => Domain::count(),
            'hosting' => Hosting::count(),
            'orders' => Order::latest()->take(8)->get(),
            'activities' => ActivityLog::with('user')->latest()->take(20)->get(),
            'performanceMonthLabels' => $monthLabels,
            'monthlyOrderCounts' => $monthKeys->map(fn ($key) => (int) ($monthlyOrderCounts[$key] ?? 0))->values(),
            'monthlyInvoiceSeries' => $invoiceSeries,
        ]);
    }

    public function customers(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $customers = User::where('role', 'customer')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($customerQuery) use ($search) {
                    $customerQuery->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                });
            })
            ->withCount(['hostings', 'domains', 'orders'])
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.customers', compact('customers', 'search'));
    }

    public function domains()
    {
        $domains = Domain::with(['user', 'registrationOrderItem.order'])->latest()->paginate(25);
        return view('admin.domains', compact('domains'));
    }

    public function hosting(Request $request)
    {
        $page = 1;
        $focusHostingId = $request->integer('focus_hosting');

        if ($focusHostingId) {
            $target = Hosting::find($focusHostingId);

            if ($target) {
                $accountsBeforeTarget = Hosting::where(function ($query) use ($target) {
                    $query->where('created_at', '>', $target->created_at)
                        ->orWhere(function ($tieQuery) use ($target) {
                            $tieQuery->where('created_at', $target->created_at)
                                ->where('id', '>', $target->id);
                        });
                })->count();

                $page = (int) floor($accountsBeforeTarget / 25) + 1;
            }
        }

        $hosting = Hosting::with('user', 'domainRelation', 'plan')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25, ['*'], 'page', $page)
            ->withQueryString();

        return view('admin.hosting', compact('hosting'));
    }

    public function supportTickets()
    {
        $tickets = SupportTicket::with(['user', 'hosting'])
            ->latest()
            ->paginate(25);

        $ticketCounts = [
            'open' => SupportTicket::where('status', 'open')->count(),
            'in_progress' => SupportTicket::where('status', 'in_progress')->count(),
            'resolved' => SupportTicket::where('status', 'resolved')->count(),
            'closed' => SupportTicket::where('status', 'closed')->count(),
        ];

        return view('admin.support', compact('tickets', 'ticketCounts'));
    }

    public function updateSupportTicket(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
        ]);

        $ticket->update(['status' => $data['status']]);

        return back()->with('status', 'Support ticket status updated.');
    }

    public function plans()
    {
        $plans = Plan::orderByDesc('id')->get();
        return view('admin.plans', compact('plans'));
    }

    public function updatePlan(Request $request, Plan $plan)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'cpanel_planid' => ['required', 'string', 'max:128'],
        ]);
        $plan->update($data);
        return back()->with('status', 'Hosting plan and WHM package updated.');
    }

    public function updateOrderRegistrant(Request $request, Order $order)
    {
        abort_unless($order->status === 'paid', 422, 'Only paid orders can be updated.');

        $data = $request->validate([
            'registrant.name' => ['required', 'string', 'max:255'],
            'registrant.email' => ['required', 'email', 'max:255'],
            'registrant.company' => ['nullable', 'string', 'max:255'],
            'registrant.address_line_1' => ['required', 'string', 'max:64'],
            'registrant.address_line_2' => ['nullable', 'string', 'max:64'],
            'registrant.city' => ['required', 'string', 'max:64'],
            'registrant.state' => ['required', 'string', 'max:128'],
            'registrant.country' => ['required', 'string', 'size:2'],
            'registrant.zipcode' => ['required', 'string', 'max:16'],
            'registrant.phone_cc' => ['required', 'regex:/^\d{1,3}$/'],
            'registrant.phone' => ['required', 'regex:/^\d{4,15}$/'],
            'registrant.nameservers' => ['required', 'array', 'size:2'],
            'registrant.nameservers.0' => ['required', 'string', 'max:253'],
            'registrant.nameservers.1' => ['required', 'string', 'max:253'],
        ])['registrant'];

        $domainItems = $order->items()->where('type', 'domain')->get();
        $updated = 0;
        foreach ($domainItems as $item) {
            $meta = $item->meta ?? [];
            if (($meta['domain_option'] ?? 'register') !== 'register') continue;
            $meta['registrant'] = $data;
            unset($meta['registration_error'], $meta['registration_attempted_at']);
            $item->update(['meta' => $meta]);
            $updated++;
        }

        abort_if($updated === 0, 422, 'This order has no domain registration item to update.');
        return back()->with('status', 'Registrant details saved to the paid order. You can now retry failed provisioning.');
    }


    public function retryDomainRegistration(Domain $domain)
    {
        abort_unless($domain->ownership_source === 'vesselhost', 422, 'Only domains registered through Vesselhost can be retried here.');

        $item = $domain->registrationOrderItem;
        abort_unless($item && $item->order && $item->order->status === 'paid', 422, 'The original paid domain order item could not be found.');

        ProvisionDomain::dispatchSync((int) $item->getKey());
        $domain->refresh();

        return back()->with(
            'status',
            $domain->registration_status === 'registered'
                ? $domain->domain . ' was registered successfully.'
                : 'Registration did not complete: ' . ($domain->registration_error ?: $domain->registration_status)
        );
    }

    public function markDomainExternal(Domain $domain)
    {
        $domain->forceFill([
            'ownership_source' => 'external',
            'registration_status' => 'not_required',
            'registration_error' => null,
        ])->save();

        return back()->with('status', $domain->domain . ' marked as an externally registered domain. No registrar registration will be attempted.');
    }

    public function domainPrices()
    {
        $domainPrices = DomainPrice::orderBy('tld')->get();
        return view('admin.domain-prices', compact('domainPrices'));
    }

    public function storeDomainPrice(Request $request)
    {
        $data = $request->validate([
            'tld' => ['required', 'string', 'max:100'],
            'registration_price' => ['required', 'numeric', 'min:0'],
            'renewal_price' => ['required', 'numeric', 'min:0'],
            'transfer_price' => ['required', 'numeric', 'min:0'],
        ]);
        $data['tld'] = '.' . ltrim(strtolower(trim($data['tld'])), '.');
        // Production databases may have an older schema where active has no default.
        // New extensions should be enabled immediately after the admin adds them.
        $data['active'] = true;
        DomainPrice::create($data);
        return back()->with('status', 'Domain extension pricing added.');
    }

    public function updateDomainPrice(Request $request, DomainPrice $domainPrice)
    {
        $data = $request->validate([
            'registration_price' => ['required', 'numeric', 'min:0'],
            'renewal_price' => ['required', 'numeric', 'min:0'],
            'transfer_price' => ['required', 'numeric', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);
        $domainPrice->update([
            'registration_price' => $data['registration_price'],
            'renewal_price' => $data['renewal_price'],
            'transfer_price' => $data['transfer_price'],
            'active' => $request->boolean('active'),
        ]);
        return back()->with('status', $domainPrice->tld . ' pricing updated.');
    }

    public function orders()
    {
        $orders = Order::with(['user', 'items'])->latest()->paginate(25);
        return view('admin.orders', compact('orders'));
    }

    public function retryOrderProvisioning(Order $order)
    {
        abort_unless($order->status === 'paid', 422, 'Only paid orders can be provisioned.');

        if ($order->provisioning_status !== 'failed') {
            return back()->with('status', 'This order is not marked as failed, so provisioning was not retried.');
        }

        $order->update([
            'provisioning_status' => 'queued',
            'provisioning_error' => null,
        ]);
        app(\\App\\Services\\ActivityLogger::class)->log('order.provisioning.retry_started', 'provisioning', 'Administrator retried provisioning for order ' . $order->number . '.', $order, 'info', ['order_number' => $order->number], auth()->id());

        try {
            ProvisionHosting::dispatchSync($order->getKey());
            foreach ($order->items()->where('type', 'domain')->pluck('id') as $domainItemId) {
                ProvisionDomain::dispatchSync((int) $domainItemId);
            }
        } catch (Throwable $e) {
            app(\\App\\Services\\ActivityLogger::class)->log('order.provisioning.retry_failed', 'provisioning', 'Administrator provisioning retry failed for order ' . $order->number . '.', $order, 'failed', ['order_number' => $order->number, 'error' => $e->getMessage()], auth()->id());
            Log::error('Manual order provisioning retry failed', [
                'order' => $order->number,
                'error' => $e->getMessage(),
            ]);

            $order->refresh();

            return back()->with(
                'status',
                'Provisioning retry failed: ' . ($order->provisioning_error ?: $e->getMessage())
            );
        }

        $order->refresh();
        app(\\App\\Services\\ActivityLogger::class)->log('order.provisioning.retry_finished', 'provisioning', 'Administrator provisioning retry finished for order ' . $order->number . '.', $order, $order->provisioning_status === 'completed' ? 'success' : 'warning', ['order_number' => $order->number, 'provisioning_status' => $order->provisioning_status], auth()->id());

        return back()->with(
            'status',
            $order->provisioning_status === 'completed'
                ? 'Provisioning retry succeeded. The hosting account was created in WHM.'
                : 'Provisioning retry finished with status: ' . (string) $order->provisioning_status . '.'
        );
    }

    public function markOrderPaidOffline(Request $request, Order $order)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:bank_transfer,cash,pos,other'],
            'reference' => ['nullable', 'string', 'max:255'],
            'received_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $expectedCents = (int) round(((float) $order->total) * 100);
        $receivedCents = (int) round(((float) $data['amount']) * 100);

        if ($receivedCents !== $expectedCents) {
            return back()->withErrors([
                'amount' => 'The amount must match the full order total. Record a separate adjustment before marking a partially paid order as fully paid.',
            ])->withInput();
        }

        abort_unless(in_array($order->status, ['pending', 'payment_failed'], true), 422, 'This order cannot be marked as paid.');

        $secret = config('services.paystack.secret');
        if (!$secret) {
            return back()->withErrors(['payment' => 'Paystack is not configured. The offline payment was not recorded.'])->withInput();
        }

        // Create a Paystack transaction record for the same order amount.
        // No authorization URL is shown to the customer. The order itself is
        // the source of truth for the offline payment; details are included
        // in Paystack metadata for audit/reference purposes.
        $paystackReference = 'VH-OFF-' . $order->number . '-' . strtoupper(str()->random(8));
        $paystackResponse = Http::acceptJson()
            ->withToken($secret)
            ->timeout(20)
            ->post('https://api.paystack.co/transaction/initialize', [
                'email' => $order->user?->email,
                'amount' => $receivedCents,
                'currency' => strtoupper((string) $order->currency),
                'reference' => $paystackReference,
                'metadata' => [
                    'order_id' => (string) $order->getKey(),
                    'order_number' => $order->number,
                    'payment_type' => 'offline_admin_record',
                    'offline_method' => $data['method'],
                    'offline_reference' => $data['reference'] ?? null,
                    'offline_received_at' => $data['received_at'],
                    'offline_note' => $data['note'] ?? null,
                    'recorded_by_admin' => $request->user()->id,
                ],
            ]);

        if (!$paystackResponse->successful() || !$paystackResponse->json('status')) {
            Log::error('Paystack offline transaction initialization failed', [
                'order' => $order->number,
                'response' => $paystackResponse->json(),
            ]);

            return back()->withErrors([
                'payment' => 'Paystack could not create the transaction record. No offline payment was recorded.',
            ])->withInput();
        }

        $paystackReference = (string) $paystackResponse->json('data.reference', $paystackReference);

        DB::transaction(function () use ($request, $order, $data, $paystackReference) {
            $lockedOrder = Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'paid' || $lockedOrder->status === 'completed') {
                throw new \Illuminate\Http\Exceptions\HttpResponseException(
                    redirect()->back()->withErrors(['payment' => 'This order has already been marked as paid.'])
                );
            }

            abort_unless(in_array($lockedOrder->status, ['pending', 'payment_failed'], true), 422, 'This order cannot be marked as paid.');

            $lockedOrder->update([
                'status' => 'paid',
                'payment_reference' => $paystackReference,
                'offline_payment_method' => $data['method'],
                'offline_payment_reference' => $data['reference'] ?? null,
                'offline_payment_note' => $data['note'] ?? null,
                'offline_payment_recorded_by' => $request->user()->id,
                'paid_at' => $data['received_at'],
                'provisioning_status' => 'queued',
                'provisioning_error' => null,
            ]);

        });

        $order->refresh();
        app(\\App\\Services\\ActivityLogger::class)->log('payment.offline.recorded', 'billing', 'Administrator recorded an offline payment for order ' . $order->number . '.', $order, 'success', ['order_number' => $order->number, 'amount' => $data['amount'], 'currency' => $order->currency, 'method' => $data['method'], 'reference' => $data['reference'] ?? null, 'received_at' => $data['received_at']], $request->user()->id);
        $order->user?->notify(new VesselhostNotification(
            'Offline payment recorded',
            'Your offline payment for order ' . $order->number . ' has been recorded by Vesselhost.',
            '/dashboard/orders',
            'payment_confirmed',
            'in_app'
        ));

        // Run provisioning in this request after the payment transaction commits.
        // This guarantees WHM createacct is called immediately without depending
        // on a separately running queue worker.
        $hostingFailure = null;
        try {
            ProvisionHosting::dispatchSync($order->getKey());
        } catch (Throwable $e) {
            report($e);
            Log::error('Immediate offline-order hosting provisioning failed', [
                'order' => $order->number,
                'error' => $e->getMessage(),
            ]);
            $hostingFailure = $e->getMessage();
        }

        // Domain registration is a separate fulfilment path and must still run
        // even when WHM hosting provisioning fails.
        foreach ($order->items()->where('type', 'domain')->pluck('id') as $domainItemId) {
            try {
                ProvisionDomain::dispatchSync((int) $domainItemId);
            } catch (Throwable $e) {
                report($e);
                Log::error('Immediate offline-order domain fulfilment failed', [
                    'order' => $order->number,
                    'order_item_id' => $domainItemId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $order->refresh();

        $message = $hostingFailure
            ? 'Offline payment recorded. WHM hosting provisioning failed, but domain fulfilment was processed independently.'
            : ($order->provisioning_status === 'completed'
                ? 'Offline payment recorded and hosting provisioned successfully in WHM.'
                : 'Offline payment recorded. Hosting provisioning status: ' . (string) $order->provisioning_status . '.');

        return redirect()->route('admin.orders')->with('status', $message);
    }
}
