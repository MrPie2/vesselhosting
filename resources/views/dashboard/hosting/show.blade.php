@extends('layouts.dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <a class="small text-vh text-decoration-none" href="{{ route('dashboard.hosting') }}">← All hosting accounts</a>
        <h2 class="fw-bold mt-2 mb-1">{{ $hosting->domain ?: 'Hosting account' }}</h2>
        <div class="text-secondary small">{{ $hosting->server_hostname ?: 'Server not assigned' }} · cPanel user: {{ $hosting->username ?: 'Pending' }}</div>
    </div>
    <span class="badge {{ strtolower((string) $hosting->status) === 'active' ? 'bg-success' : 'bg-secondary' }} px-3 py-2">
        {{ ucfirst($hosting->status ?: $hosting->provisioning_status ?: 'Pending') }}
    </span>
</div>

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

@if($accessUnavailable)
    <div class="alert alert-warning">
        @if(strtolower((string) $hosting->status) === 'terminated' || strtolower((string) $hosting->provisioning_status) === 'terminated')
            This hosting account has been terminated. Server management actions are unavailable.
        @else
            This hosting account is suspended. Server management actions are unavailable until it is reactivated.
        @endif
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="small text-secondary">Hosting plan</div>
            <div class="h5 fw-bold mt-2 mb-1">{{ $hosting->plan?->name ?: $hosting->plan_name ?: 'Not available' }}</div>
            <div class="small text-secondary">{{ $hosting->plan?->bandwidth ?: $hosting->bandwidth ?: 'Bandwidth quota not listed' }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="small text-secondary">Registration date</div>
            <div class="h5 fw-bold mt-2 mb-1">{{ $hosting->created_at?->format('M d, Y') ?: 'Not available' }}</div>
            <div class="small text-secondary">Hosting account created</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="small text-secondary">Expiry date</div>
            <div class="h5 fw-bold mt-2 mb-1">{{ $hosting->expiry_date?->format('M d, Y') ?: 'Not set' }}</div>
            <div class="small text-secondary">Current hosting term</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="small text-secondary">Next renewal</div>
            <div class="h5 fw-bold mt-2 mb-1">{{ $hosting->expiry_date?->format('M d, Y') ?: 'Not scheduled' }}</div>
            <div class="small text-secondary">Renewal due date</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="table-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Resource usage</h5>
                    <p class="small text-secondary mb-0">Live values retrieved from your cPanel server.</p>
                </div>
                <i class="bi bi-activity fs-4 text-vh"></i>
            </div>
            @if($accountSummaryError)
                <div class="text-secondary small">{{ $accountSummaryError }}</div>
            @elseif(is_array($accountSummary))
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="small text-secondary">Disk usage</div>
                            <div class="h5 fw-bold mb-0">{{ $accountSummary['diskused'] ?? 'Not reported' }}</div>
                            <div class="small text-secondary">Quota: {{ $accountSummary['disklimit'] ?? 'Not reported' }}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="small text-secondary">Bandwidth quota</div>
                            <div class="h5 fw-bold mb-0">{{ $accountSummary['bandwidthlimit'] ?? $hosting->plan?->bandwidth ?? 'Not reported' }}</div>
                            <div class="small text-secondary">Current usage is provided by the server's bandwidth report.</div>
                        </div>
                    </div>
                </div>
            @else
                <div class="text-secondary small">Usage information will appear when the cPanel account is fully provisioned.</div>
            @endif
        </div>

        <div class="table-card p-4 mb-4">
            <h5 class="fw-bold mb-1">Hosting services</h5>
            <p class="small text-secondary mb-3">Server tools will be enabled as each cPanel integration is connected.</p>
            <div class="row g-3">
                @foreach([
                    ['Email accounts', 'bi-envelope', 'Create and manage mailboxes'],
                    ['MySQL databases', 'bi-database', 'Create databases and users'],
                    ['phpMyAdmin', 'bi-table', 'Manage database tables'],
                    ['Redis', 'bi-lightning-charge', 'Configure Redis cache'],
                    ['SSL certificates', 'bi-shield-lock', 'Manage SSL certificates'],
                    ["Let's Encrypt", 'bi-lock', 'Issue and renew free SSL'],
                ] as $service)
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100 d-flex align-items-center gap-3">
                            <i class="bi {{ $service[1] }} fs-4 text-vh"></i>
                            <div>
                                <div class="fw-semibold">{{ $service[0] }}</div>
                                <div class="small text-secondary">{{ $service[2] }}</div>
                                <span class="small text-secondary">Integration pending</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        @unless($accessUnavailable)
            <div class="table-card p-4 mb-4">
                <h5 class="fw-bold mb-1">Request account suspension</h5>
                <p class="small text-secondary">This sends a request to Vesselhost support. Your account will not be suspended until the request is reviewed.</p>
                <form method="POST" action="{{ route('dashboard.hosting.tickets.store', $hosting) }}">
                    @csrf
                    <input type="hidden" name="type" value="suspension">
                    <input type="hidden" name="subject" value="Hosting suspension request">
                    <label class="form-label small fw-semibold">Reason for suspension</label>
                    <textarea class="form-control mb-3" name="message" rows="3" minlength="10" maxlength="5000" required placeholder="Tell us why you want this hosting account suspended."></textarea>
                    <button class="btn btn-outline-danger w-100" type="submit">Submit suspension request</button>
                </form>
            </div>

            <div class="table-card p-4 mb-4">
                <h5 class="fw-bold mb-1">Create support ticket</h5>
                <p class="small text-secondary">Contact our team about this hosting account.</p>
                <form method="POST" action="{{ route('dashboard.hosting.tickets.store', $hosting) }}">
                    @csrf
                    <input type="hidden" name="type" value="support">
                    <label class="form-label small fw-semibold">Subject</label>
                    <input class="form-control mb-3" name="subject" maxlength="180" required>
                    <label class="form-label small fw-semibold">Message</label>
                    <textarea class="form-control mb-3" name="message" rows="4" minlength="10" maxlength="5000" required></textarea>
                    <button class="btn btn-vh w-100" type="submit">Submit support ticket</button>
                </form>
            </div>
        @endunless

        <div class="table-card p-4">
            <h5 class="fw-bold mb-3">Recent requests</h5>
            @forelse($tickets as $ticket)
                <div class="py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="fw-semibold small">{{ $ticket->subject }}</span>
                        <span class="badge bg-light text-dark">{{ ucfirst($ticket->status) }}</span>
                    </div>
                    <div class="small text-secondary">{{ ucfirst($ticket->type) }} · {{ $ticket->created_at->format('M d, Y') }}</div>
                </div>
            @empty
                <div class="small text-secondary">No requests submitted for this account yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection