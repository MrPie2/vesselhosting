@extends('layouts.dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <a href="{{ route('admin.customers') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to customers</a>
        <h2 class="fw-bold mt-2 mb-1">{{ $customer->name }}</h2>
        <div class="text-secondary">{{ $customer->email }} <span class="mx-1">·</span> Customer #{{ $customer->id }}</div>
    </div>
    <span class="badge {{ $customer->email_verified_at ? 'text-bg-success' : 'text-bg-warning' }}">{{ $customer->email_verified_at ? 'Email verified' : 'Email not verified' }}</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body"><div class="small text-secondary">Hosting accounts</div><div class="h3 fw-bold mb-0">{{ $summary['hosting'] }}</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body"><div class="small text-secondary">Domains</div><div class="h3 fw-bold mb-0">{{ $summary['domains'] }}</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body"><div class="small text-secondary">Orders / invoices</div><div class="h3 fw-bold mb-0">{{ $summary['orders'] }}</div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body"><div class="small text-secondary">Open support tickets</div><div class="h3 fw-bold mb-0">{{ $summary['open_tickets'] }}</div></div></div></div>
</div>

<div class="row g-4">
    <div class="col-12">
        <section class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0">Customer records</h5><span class="small text-secondary">Account information</span></div>
                <div class="row g-3">
                    <div class="col-md-4"><div class="small text-secondary">Full name</div><div class="fw-semibold">{{ $customer->name }}</div></div>
                    <div class="col-md-4"><div class="small text-secondary">Email address</div><div class="fw-semibold text-break">{{ $customer->email }}</div></div>
                    <div class="col-md-4"><div class="small text-secondary">Customer since</div><div class="fw-semibold">{{ $customer->created_at?->format('M d, Y') ?: '—' }}</div></div>
                    <div class="col-md-4"><div class="small text-secondary">Last updated</div><div class="fw-semibold">{{ $customer->updated_at?->format('M d, Y') ?: '—' }}</div></div>
                    <div class="col-md-4"><div class="small text-secondary">Email verification</div><div class="fw-semibold">{{ $customer->email_verified_at?->format('M d, Y') ?: 'Not verified' }}</div></div>
                    <div class="col-md-4"><div class="small text-secondary">Account role</div><div class="fw-semibold">{{ ucfirst($customer->role) }}</div></div>
                </div>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h5 class="fw-bold mb-0">Hosting services</h5><span class="small text-secondary">{{ $customer->hostings->count() }} account(s)</span></div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Domain / account</th><th>Plan</th><th>Server</th><th>Status</th><th>Expiry</th><th>cPanel user</th></tr></thead>
                        <tbody>
                        @forelse($customer->hostings as $hosting)
                            <tr>
                                <td class="fw-semibold">{{ $hosting->domain ?: '—' }}</td>
                                <td>{{ $hosting->plan?->name ?: $hosting->plan_id ?: '—' }}</td>
                                <td>{{ $hosting->server_hostname ?: '—' }}</td>
                                <td><span class="badge text-bg-{{ strtolower((string)$hosting->status) === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($hosting->status ?: 'unknown') }}</span><div class="small text-secondary">{{ $hosting->provisioning_status }}</div></td>
                                <td>{{ $hosting->expiry_date?->format('M d, Y') ?: '—' }}</td>
                                <td>{{ $hosting->username ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary py-4">No hosting services subscribed.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h5 class="fw-bold mb-0">Domain services</h5><span class="small text-secondary">{{ $customer->domains->count() }} domain(s)</span></div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Domain</th><th>Ownership</th><th>Registration</th><th>DNS</th><th>Expiry</th></tr></thead>
                        <tbody>
                        @forelse($customer->domains as $domain)
                            <tr>
                                <td class="fw-semibold">{{ $domain->domain }}</td>
                                <td>{{ ucfirst(str_replace('_',' ',$domain->ownership_source ?: 'unknown')) }}</td>
                                <td>{{ ucfirst(str_replace('_',' ',$domain->registration_status ?: 'unknown')) }}</td>
                                <td>{{ ucfirst(str_replace('_',' ',$domain->dns_status ?: 'unknown')) }}</td>
                                <td>{{ $domain->expiry_date?->format('M d, Y') ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary py-4">No domain services subscribed.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Billing history</h5>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Invoice / order</th><th>Items</th><th>Status</th><th>Total</th><th>Created</th></tr></thead>
                        <tbody>
                        @forelse($customer->orders as $order)
                            <tr>
                                <td class="fw-semibold">{{ $order->number }}</td>
                                <td><div class="small">{{ $order->items->pluck('description')->filter()->implode(', ') ?: '—' }}</div></td>
                                <td>{{ ucfirst(str_replace('_',' ',$order->status)) }}</td>
                                <td>{{ $order->currency }} {{ number_format((float)$order->total, 2) }}</td>
                                <td>{{ $order->created_at?->format('M d, Y') ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary py-4">No invoices or orders found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Support history</h5>
                @forelse($tickets as $ticket)
                    <div class="border rounded-3 p-3 mb-2">
                        <div class="d-flex flex-wrap justify-content-between gap-2"><strong>{{ $ticket->subject }}</strong><span class="badge text-bg-light">{{ ucfirst(str_replace('_',' ',$ticket->status)) }}</span></div>
                        <div class="small text-secondary mt-1">{{ $ticket->hosting?->domain ?: 'General support' }} · {{ $ticket->created_at?->format('M d, Y') }}</div>
                        <div class="small mt-2">{{ $ticket->message }}</div>
                        @if($ticket->messages->isNotEmpty())
                            <div class="small text-secondary mt-2">{{ $ticket->messages->count() }} conversation reply/replies</div>
                        @endif
                    </div>
                @empty
                    <div class="text-secondary">No support tickets found.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
