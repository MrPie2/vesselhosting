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
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Email accounts</h5>
                    <p class="small text-secondary mb-0">Create and remove mailboxes on this hosting account.</p>
                </div>
                <i class="bi bi-envelope fs-4 text-vh"></i>
            </div>
            @if(isset($emailAccountsError) && $emailAccountsError)
                <div class="small text-secondary">{{ $emailAccountsError }}</div>
            @else
                <div class="table-responsive mb-3">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Email address</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                        @forelse($emailAccounts as $mailbox)
                            @php
                                $mailAddress = is_array($mailbox)
                                    ? (string) ($mailbox['email'] ?? $mailbox['email_address'] ?? '')
                                    : (string) $mailbox;
                                if ($mailAddress === '' && is_array($mailbox) && !empty($mailbox['login']) && !empty($mailbox['domain'])) {
                                    $mailAddress = $mailbox['login'].'@'.$mailbox['domain'];
                                }
                            @endphp
                            @if($mailAddress !== '')
                                <tr>
                                    <td class="small">{{ $mailAddress }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('dashboard.hosting.emails.destroy', $hosting) }}" onsubmit="return confirm('Delete this email account? This action cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="email_address" value="{{ $mailAddress }}">
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="2" class="small text-secondary">No email accounts found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
            @unless($accessUnavailable)
                <form method="POST" action="{{ route('dashboard.hosting.emails.store', $hosting) }}" class="border-top pt-3">
                    @csrf
                    <div class="fw-semibold mb-2">Create email account</div>
                    <label class="form-label small">Email username</label>
                    <div class="input-group mb-2">
                        <input class="form-control" name="email" maxlength="64" required pattern="[A-Za-z0-9._+-]+" placeholder="hello">
                        <span class="input-group-text">{{ $hosting->domain }}</span>
                    </div>
                    <label class="form-label small">Password</label>
                    <input class="form-control mb-2" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                    <label class="form-label small">Mailbox quota (MB, 0 = unlimited)</label>
                    <input class="form-control mb-3" type="number" name="quota" min="0" max="100000" value="1024" required>
                    <button class="btn btn-vh w-100" type="submit">Create email account</button>
                </form>
            @endunless
        </div>

        <div class="table-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-1">MySQL databases</h5>
                    <p class="small text-secondary mb-0">Create and manage databases for this hosting account.</p>
                </div>
                <i class="bi bi-database fs-4 text-vh"></i>
            </div>
            @if(isset($databasesError) && $databasesError)
                <div class="small text-secondary">{{ $databasesError }}</div>
            @else
                <div class="table-responsive mb-3">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Database</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                        @forelse($databases as $database)
                            @php
                                $databaseName = is_array($database)
                                    ? (string) ($database['database'] ?? $database['name'] ?? $database['db'] ?? '')
                                    : (string) $database;
                            @endphp
                            @if($databaseName !== '')
                                <tr>
                                    <td class="small">{{ $databaseName }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('dashboard.hosting.databases.destroy', $hosting) }}" onsubmit="return confirm('Delete this database and its data? This action cannot be undone.');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="database" value="{{ $databaseName }}">
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="2" class="small text-secondary">No databases found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
            @unless($accessUnavailable)
                <form method="POST" action="{{ route('dashboard.hosting.databases.store', $hosting) }}" class="border-top pt-3">
                    @csrf
                    <label class="form-label small fw-semibold">New database name</label>
                    <input class="form-control mb-2" name="database" maxlength="40" pattern="[A-Za-z0-9_]+" required placeholder="myapp">
                    <div class="small text-secondary mb-3">Your cPanel username prefix will be applied automatically.</div>
                    <button class="btn btn-vh w-100" type="submit">Create database</button>
                </form>
            @endunless
        </div>

        <div class="table-card p-4 mb-4">
            <h5 class="fw-bold mb-1">MySQL users</h5>
            <p class="small text-secondary mb-3">Create a database user and grant it access to one of your databases.</p>
            @if(isset($databaseUsersError) && $databaseUsersError)
                <div class="small text-secondary">{{ $databaseUsersError }}</div>
            @else
                <div class="table-responsive mb-3">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Database user</th></tr></thead>
                        <tbody>
                        @forelse($databaseUsers as $databaseUser)
                            @php
                                $databaseUserName = is_array($databaseUser)
                                    ? (string) ($databaseUser['user'] ?? $databaseUser['name'] ?? '')
                                    : (string) $databaseUser;
                            @endphp
                            @if($databaseUserName !== '')
                                <tr><td class="small">{{ $databaseUserName }}</td></tr>
                            @endif
                        @empty
                            <tr><td class="small text-secondary">No database users found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
            @unless($accessUnavailable)
                <form method="POST" action="{{ route('dashboard.hosting.database-users.store', $hosting) }}" class="border-top pt-3">
                    @csrf
                    <label class="form-label small fw-semibold">Database user name</label>
                    <input class="form-control mb-2" name="database_user" maxlength="16" pattern="[A-Za-z0-9_]+" required placeholder="appuser">
                    <label class="form-label small fw-semibold">Password</label>
                    <input class="form-control mb-2" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                    <label class="form-label small fw-semibold">Assign to database</label>
                    <select class="form-select mb-3" name="database" required>
                        <option value="">Select a database</option>
                        @foreach($databases as $database)
                            @php
                                $databaseName = is_array($database)
                                    ? (string) ($database['database'] ?? $database['name'] ?? $database['db'] ?? '')
                                    : (string) $database;
                            @endphp
                            @if($databaseName !== '')
                                <option value="{{ $databaseName }}">{{ $databaseName }}</option>
                            @endif
                        @endforeach
                    </select>
                    <div class="small text-secondary mb-3">All privileges will be granted on the selected database. cPanel applies your account prefix automatically.</div>
                    <button class="btn btn-vh w-100" type="submit">Create user and assign privileges</button>
                </form>
            @endunless
        </div>

        <div class="table-card p-4 mb-4">
            <h5 class="fw-bold mb-1">Database tools</h5>
            <p class="small text-secondary">Open phpMyAdmin through a temporary, server-generated cPanel session. No cPanel password is exposed.</p>
            @unless($accessUnavailable)
                <a class="btn btn-outline-primary w-100" href="{{ route('dashboard.hosting.phpmyadmin', $hosting) }}" target="_blank" rel="noopener">
                    <i class="bi bi-box-arrow-up-right me-2"></i>Open phpMyAdmin
                </a>
            @else
                <span class="small text-secondary">Unavailable while this hosting account is inactive.</span>
            @endunless
        </div>

        <div class="table-card p-4 mb-4">
            <h5 class="fw-bold mb-1">Other hosting tools</h5>
            <p class="small text-secondary mb-3">These integrations are not connected yet.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="fw-semibold"><i class="bi bi-lightning-charge me-2 text-vh"></i>Redis</div>
                        <div class="small text-secondary">Redis configuration is not available yet.</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="fw-semibold"><i class="bi bi-shield-lock me-2 text-vh"></i>SSL / Let's Encrypt</div>
                        <div class="small text-secondary">Certificate management is not available yet.</div>
                    </div>
                </div>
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