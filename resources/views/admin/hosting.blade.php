@extends('layouts.dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Hosting management</h2>
        <p class="text-secondary mb-0">Manage cPanel accounts and their registered domains.</p>
    </div>
    <span class="badge text-bg-light">{{ $hosting->total() }} accounts</span>
</div>

@if($errors->any())
    <div class="alert alert-danger rounded-3">
        <strong>Action could not be completed.</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="d-grid gap-3">
    @forelse($hosting as $account)
        @php
            $linkedDomain = $account->domainRelation;
            $primaryDomain = $account->domain ?: ($linkedDomain?->domain ?: 'No domain linked');
            $isSuspended = strtolower((string) $account->status) === 'suspended' || strtolower((string) $account->provisioning_status) === 'suspended';
            $isTerminated = strtolower((string) $account->status) === 'terminated' || strtolower((string) $account->provisioning_status) === 'terminated';
            $actionId = 'hosting-actions-' . $account->id;
            $nameservers = [
                $linkedDomain?->nameserver_1,
                $linkedDomain?->nameserver_2,
                $linkedDomain?->nameserver_3,
                $linkedDomain?->nameserver_4,
            ];
        @endphp

        <section class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-body p-3 p-lg-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <h5 class="fw-bold mb-0 text-break">{{ $primaryDomain }}</h5>
                            <span class="badge {{ $isSuspended ? 'text-bg-danger' : 'text-bg-success' }}">{{ ucfirst($account->status ?: 'unknown') }}</span>
                        </div>
                        <div class="small text-secondary">
                            {{ $account->user?->email ?? 'Customer unavailable' }}
                            <span class="mx-1">·</span>
                            {{ $account->plan?->name ?? 'Plan unavailable' }}
                            <span class="mx-1">·</span>
                            cPanel user: <strong>{{ $account->username ?: 'Not set' }}</strong>
                        </div>
                        <div class="small text-secondary mt-1">
                            Server: {{ $account->server_hostname ?: 'Default WHM server' }}
                            <span class="mx-1">·</span>
                            Provisioning: {{ $account->provisioning_status ?: 'Not recorded' }}
                        </div>
                    </div>
                    @unless($isTerminated)
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.hosting.account-info', $account) }}">
                                <i class="bi bi-info-circle me-1"></i> Account info
                            </a>
                            @if($isSuspended)
                                <form method="POST" action="{{ route('admin.hosting.unsuspend', $account) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-success" type="submit" onclick="return confirm('Unsuspend this hosting account and restore customer access?')">
                                        <i class="bi bi-unlock me-1"></i> Unsuspend account
                                    </button>
                                </form>
                            @endif
                            <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $actionId }}" aria-expanded="false" aria-controls="{{ $actionId }}">
                                <i class="bi bi-sliders me-1"></i> Manage hosting
                            </button>
                        </div>
                    @else
                        <span class="badge text-bg-dark"><i class="bi bi-lock-fill me-1"></i> Account terminated</span>
                    @endunless
                </div>

                @unless($isTerminated)
                <div class="mt-3">
                    <button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#renewal-invoice-{{ $account->id }}">
                        <i class="bi bi-receipt me-1"></i> Create renewal invoice
                    </button>
                    <div class="collapse mt-3" id="renewal-invoice-{{ $account->id }}">
                        <form method="POST" action="{{ route('admin.hosting.renewal-invoice', $account) }}" class="border rounded-3 p-3">
                            @csrf
                            <div class="fw-semibold mb-2">Hosting renewal invoice</div>
                            <div class="row g-2 align-items-end">
                                <div class="col-md-3"><label class="form-label small">Renewal period</label><select class="form-select form-select-sm" name="months" required><option value="1">1 month</option><option value="3">3 months</option><option value="6">6 months</option><option value="12" selected>12 months</option><option value="24">24 months</option><option value="36">36 months</option></select></div>
                                <div class="col-md-3"><label class="form-label small">Amount</label><input class="form-control form-control-sm" type="number" name="amount" min="0.01" step="0.01" required placeholder="Invoice total"></div>
                                <div class="col-md-2"><label class="form-label small">Currency</label><input class="form-control form-control-sm text-uppercase" name="currency" value="NGN" minlength="3" maxlength="3" required></div>
                                <div class="col-md-4"><label class="form-label small">Invoice note (optional)</label><input class="form-control form-control-sm" name="note" maxlength="500" placeholder="Internal billing note"></div>
                                <div class="col-12"><button class="btn btn-sm btn-success" type="submit" onclick="return confirm('Create a pending hosting renewal invoice for this customer?')">Create invoice</button></div>
                            </div>
                            <div class="form-text mt-2">The invoice will appear in the customer's Billing area. The hosting renewal period and amount are recorded against this hosting account.</div>
                        </form>
                    </div>
                </div>
                @endunless

                @unless($isTerminated)
                <div class="collapse mt-4" id="{{ $actionId }}">
                    <hr>
                    <div class="row g-4">
                        <div class="col-12 col-xl-6">
                            <h6 class="fw-bold mb-3">Hosting account · WHM</h6>
                            <form method="POST" action="{{ route('admin.hosting.primary-domain', $account) }}" class="border rounded-3 p-3 mb-3">
                                @csrf
                                <label class="form-label fw-semibold">Change primary domain</label>
                                <div class="input-group">
                                    <input class="form-control" name="domain" value="{{ $primaryDomain }}" required maxlength="253" placeholder="example.com">
                                    <button class="btn btn-outline-primary" type="submit" onclick="return confirm('Change this cPanel account primary domain?')">Update</button>
                                </div>
                                <div class="form-text">Changes the primary domain on the cPanel account.</div>
                            </form>

                            <form method="POST" action="{{ route('admin.hosting.transfer', $account) }}" class="border border-warning rounded-3 p-3 mb-3">
                                @csrf
                                <label class="form-label fw-semibold">Transfer hosting to another customer</label>
                                <label class="form-label small" for="hosting-transfer-email-{{ $account->id }}">Destination customer's Vesselhost email</label>
                                <div class="input-group">
                                    <input
                                        id="hosting-transfer-email-{{ $account->id }}"
                                        class="form-control"
                                        type="email"
                                        name="email"
                                        required
                                        maxlength="255"
                                        placeholder="customer@example.com"
                                        autocomplete="off"
                                    >
                                    <button class="btn btn-outline-warning" type="submit" onclick="return confirm('Transfer this hosting account and its linked domain ownership to the customer with this email address? The cPanel account itself will remain on the same server.')">Transfer</button>
                                </div>
                                <div class="form-text">Moves the hosting account and its linked Vesselhost domain record to the destination customer's dashboard. cPanel configuration, server and registrar contact details are unchanged. Existing orders and invoices remain with the original customer.</div>
                            </form>

                            @if($isSuspended)
                                <form method="POST" action="{{ route('admin.hosting.unsuspend', $account) }}" class="border rounded-3 p-3 mb-3">
                                    @csrf
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div>
                                            <div class="fw-semibold">Unsuspend hosting</div>
                                            <div class="form-text">Restore access to this cPanel account.</div>
                                        </div>
                                        <button id="unsuspend-button-{{ $account->id }}" class="btn btn-success" type="submit" onclick="return confirm('Unsuspend this hosting account?')">Unsuspend</button>
                                    </div>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.hosting.suspend', $account) }}" class="border rounded-3 p-3 mb-3">
                                    @csrf
                                    <label class="form-label fw-semibold">Suspend hosting account</label>
                                    <div class="input-group">
                                        <input class="form-control" name="reason" required maxlength="255" placeholder="Reason for suspension">
                                        <button id="suspend-button-{{ $account->id }}" class="btn btn-outline-danger" type="submit" onclick="return confirm('Suspend this hosting account? The customer website and services may become unavailable.')">Suspend</button>
                                    </div>
                                </form>
                            @endif

                            @if(strtolower((string) $account->provisioning_status) !== 'terminated' && strtolower((string) $account->status) !== 'terminated')
                                <form method="POST" action="{{ route('admin.hosting.terminate', $account) }}" class="border border-danger rounded-3 p-3 mb-3">
                                    @csrf
                                    @method('DELETE')
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div>
                                            <div class="fw-semibold text-danger">Terminate hosting account</div>
                                            <div class="form-text">Permanently removes the cPanel account, website files, databases, email accounts and configuration from WHM. If the account is active, Vesselhost will suspend it first, then terminate it. This cannot be undone.</div>
                                        </div>
                                        <button class="btn btn-danger" type="submit" onclick="return confirm('SEVERE ACTION: permanently delete this cPanel account from WHM? All hosting data, databases, files and email accounts will be removed. This action cannot be undone.')">Terminate permanently</button>
                                    </div>
                                </form>
                            @endif

                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.hosting.account-info', $account) }}">
                                <i class="bi bi-card-list me-1"></i> Get full account information
                            </a>
                        </div>

                        <div class="col-12 col-xl-6">
                            <h6 class="fw-bold mb-3">Domain · ResellerClub</h6>
                            @if(!$linkedDomain?->reseller_order_id)
                                <div class="alert alert-warning small">This hosting account has no linked ResellerClub order ID. Registrar actions will remain unavailable until the domain is linked to its registrar order.</div>
                            @endif

                            <form method="POST" action="{{ route('admin.hosting.nameservers', $account) }}" class="border rounded-3 p-3 mb-3">
                                @csrf
                                <div class="fw-semibold mb-2">Update nameservers</div>
                                @for($i = 0; $i < 4; $i++)
                                    <div class="mb-2">
                                        <label class="form-label small">Nameserver {{ $i + 1 }}</label>
                                        <input class="form-control form-control-sm" name="nameservers[]" value="{{ $nameservers[$i] }}" placeholder="ns{{ $i + 1 }}.example.com" {{ $i < 2 ? 'required' : '' }}>
                                    </div>
                                @endfor
                                <button class="btn btn-outline-primary btn-sm" type="submit" onclick="return confirm('Update nameservers at ResellerClub? DNS changes may take time to propagate.')">Update nameservers</button>
                            </form>

                            <form method="POST" action="{{ route('admin.hosting.glue-records.store', $account) }}" class="border rounded-3 p-3 mb-3">
                                @csrf
                                <div class="fw-semibold mb-2">Set glue records / child nameserver</div>
                                <label class="form-label small">Nameserver hostname</label>
                                <input class="form-control form-control-sm mb-2" name="hostname" required placeholder="ns1.example.com">
                                <label class="form-label small">IP address 1</label>
                                <input class="form-control form-control-sm mb-2" name="ips[]" type="text" required placeholder="203.0.113.10">
                                <label class="form-label small">IP address 2 <span class="text-secondary">(optional)</span></label>
                                <input class="form-control form-control-sm mb-2" name="ips[]" type="text" placeholder="2001:db8::10">
                                <button class="btn btn-outline-primary btn-sm" type="submit" onclick="return confirm('Register this child nameserver and its IP addresses at the registry?')">Set glue records</button>
                            </form>

                            <form method="POST" action="{{ route('admin.hosting.glue-records.destroy', $account) }}" class="border rounded-3 p-3 mb-3">
                                @csrf
                                @method('DELETE')
                                <div class="fw-semibold mb-2">Remove glue record IP</div>
                                <input class="form-control form-control-sm mb-2" name="hostname" required placeholder="Nameserver hostname e.g. ns1.example.com">
                                <input class="form-control form-control-sm mb-2" name="ip" required placeholder="IP address to remove">
                                <button class="btn btn-outline-danger btn-sm" type="submit" onclick="return confirm('Remove this IP address from the registered child nameserver?')">Remove glue record</button>
                            </form>

                            <form method="POST" action="{{ route('admin.hosting.resend-verification', $account) }}" class="border rounded-3 p-3">
                                @csrf
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold">Registrant verification</div>
                                        <div class="form-text">Resend the domain registrant verification email.</div>
                                    </div>
                                    <button class="btn btn-outline-primary btn-sm" type="submit" onclick="return confirm('Resend the registrant verification email?')">Resend email</button>
                                </div>
                            </form>
                        </div>

                        <div class="col-12">
                            <h6 class="fw-bold mb-3">Update registrant contact</h6>
                            <form method="POST" action="{{ route('admin.hosting.registrant', $account) }}" class="border rounded-3 p-3">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-6"><label class="form-label">Full name</label><input class="form-control" name="name" required maxlength="255"></div>
                                    <div class="col-md-6"><label class="form-label">Company <span class="text-secondary">(enter N/A for individual)</span></label><input class="form-control" name="company" maxlength="255" placeholder="N/A"></div>
                                    <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required></div>
                                    <div class="col-md-6"><label class="form-label">Address line 1</label><input class="form-control" name="address_line_1" required maxlength="64"></div>
                                    <div class="col-md-6"><label class="form-label">Address line 2</label><input class="form-control" name="address_line_2" maxlength="64"></div>
                                    <div class="col-md-4"><label class="form-label">City</label><input class="form-control" name="city" required maxlength="64"></div>
                                    <div class="col-md-4"><label class="form-label">State / Province</label><input class="form-control" name="state" required maxlength="64"></div>
                                    <div class="col-md-4"><label class="form-label">Country code (2 letters)</label><input class="form-control text-uppercase" name="country" required minlength="2" maxlength="2" placeholder="NG"></div>
                                    <div class="col-md-4"><label class="form-label">Postal / ZIP code</label><input class="form-control" name="zipcode" required maxlength="16"></div>
                                    <div class="col-md-4"><label class="form-label">Phone country code</label><input class="form-control" name="phone_cc" required maxlength="3" placeholder="234"></div>
                                    <div class="col-md-4"><label class="form-label">Phone number (digits only)</label><input class="form-control" name="phone" required maxlength="13"></div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Registrant authorization</label>
                                        <select class="form-select" name="authorization" required>
                                            <option value="required" selected>Require approval from current and new registrant</option>
                                            <option value="designated_agent">Use Designated Agent (where authorized)</option>
                                        </select>
                                        <div class="form-text">Changing the registrant may trigger approval emails and a 60-day transfer lock, depending on the TLD and authorization choice.</div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="sixty_day_lock_optout" value="1" id="lock-optout-{{ $account->id }}">
                                            <label class="form-check-label" for="lock-optout-{{ $account->id }}">Request opt-out of the 60-day transfer lock if ResellerClub permits it.</label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-primary" type="submit" onclick="return confirm('Create and associate this new registrant contact? The registrar may require approval before the change is complete.')">Submit registrant change</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endunless
            </div>
        </section>
    @empty
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center text-secondary py-5">No hosting accounts found.</div>
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $hosting->links() }}</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const params = new URLSearchParams(window.location.search);
    const hostingId = params.get('focus_hosting');
    if (!hostingId) return;

    const panel = document.getElementById('hosting-actions-' + hostingId);
    const action = document.getElementById('suspend-button-' + hostingId)
        || document.getElementById('unsuspend-button-' + hostingId);

    if (!panel || !action || !window.bootstrap?.Collapse) return;

    const focusAction = function () {
        action.scrollIntoView({ behavior: 'smooth', block: 'center' });
        action.focus({ preventScroll: true });
        action.classList.add('border', 'border-2', 'border-danger');
    };

    if (panel.classList.contains('show')) {
        focusAction();
    } else {
        panel.addEventListener('shown.bs.collapse', focusAction, { once: true });
        window.bootstrap.Collapse.getOrCreateInstance(panel, { toggle: false }).show();
    }
});
</script>
@endpush

@endsection
