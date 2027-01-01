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
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100">
            <i class="bi bi-box-seam fs-3 text-vh d-block mb-2" aria-hidden="true"></i>
            <div class="small text-secondary">Hosting plan</div>
            <div class="h5 fw-bold mt-2 mb-1">{{ $hosting->plan?->name ?: $hosting->plan_name ?: 'Not available' }}</div>
            <div class="small text-secondary">{{ $hosting->plan?->bandwidth ?: $hosting->bandwidth ?: 'Bandwidth quota not listed' }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100">
            <i class="bi bi-calendar-check fs-3 text-vh d-block mb-2" aria-hidden="true"></i>
            <div class="small text-secondary">Registration date</div>
            <div class="h5 fw-bold mt-2 mb-1">{{ $hosting->created_at?->format('M d, Y') ?: 'Not available' }}</div>
            <div class="small text-secondary">Hosting account created</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100">
            <i class="bi bi-calendar-x fs-3 text-vh d-block mb-2" aria-hidden="true"></i>
            <div class="small text-secondary">Expiry date</div>
            <div class="h5 fw-bold mt-2 mb-1">{{ $hosting->expiry_date?->format('M d, Y') ?: 'Not set' }}</div>
            <div class="small text-secondary">Current hosting term</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100">
            <i class="bi bi-arrow-repeat fs-3 text-vh d-block mb-2" aria-hidden="true"></i>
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
                    <p class="small text-secondary mb-0">Live storage and current-month bandwidth from your assigned cPanel server.</p>
                </div>
                <i class="bi bi-activity fs-4 text-vh"></i>
            </div>
            @if($accountSummaryError)
                <div class="alert alert-warning small mb-0">{{ $accountSummaryError }}</div>
            @else
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold">Disk space</span>
                                <i class="bi bi-hdd fs-5 text-vh"></i>
                            </div>
                            @if($diskAvailable)
                                <div class="h4 fw-bold mb-1">{{ $diskUsedFormatted }}</div>
                                <div class="small text-secondary mb-3">Used storage</div>
                                @if($diskUnlimited)
                                    <div class="progress mb-2" style="height:10px;"><div class="progress-bar bg-primary" role="progressbar" style="width:100%"></div></div>
                                    <div class="small text-secondary">No disk quota limit</div>
                                @else
                                    <div class="progress mb-2" style="height:10px;">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $diskUsedPercent }}%" aria-valuenow="{{ $diskUsedPercent }}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <div class="d-flex justify-content-between gap-2 small">
                                        <span class="text-secondary">Used: {{ $diskUsedPercent }}%</span>
                                        <span class="text-success">Left: {{ $diskRemainingFormatted }}</span>
                                    </div>
                                    <div class="small text-secondary mt-2">Total: {{ $diskLimitFormatted }}</div>
                                @endif
                            @else
                                <div class="small text-secondary">Disk usage or quota is not reported by the server.</div>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-semibold">Bandwidth</span>
                                <i class="bi bi-bar-chart-line fs-5 text-vh"></i>
                            </div>
                            @if($bandwidthUsageError)
                                <div class="small text-secondary">{{ $bandwidthUsageError }}</div>
                            @elseif($bandwidthUsedBytes !== null)
                                <div class="h4 fw-bold mb-1">{{ $bandwidthUsedFormatted }}</div>
                                <div class="small text-secondary mb-3">Used this month</div>
                                @if($bandwidthUnlimited)
                                    <div class="progress mb-2" style="height:10px;"><div class="progress-bar bg-info" role="progressbar" style="width:100%"></div></div>
                                    <div class="small text-secondary">Unlimited monthly bandwidth</div>
                                @elseif($bandwidthLimitBytes !== null && $bandwidthLimitBytes > 0)
                                    <div class="progress mb-2" style="height:10px;">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: {{ $bandwidthUsedPercent }}%" aria-valuenow="{{ $bandwidthUsedPercent }}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <div class="d-flex justify-content-between gap-2 small">
                                        <span class="text-secondary">Used: {{ $bandwidthUsedPercent }}%</span>
                                        <span class="text-success">Left: {{ $bandwidthRemainingFormatted }}</span>
                                    </div>
                                    <div class="small text-secondary mt-2">Monthly limit: {{ $bandwidthLimitFormatted }}</div>
                                @else
                                    <div class="small text-secondary">Monthly bandwidth quota is not reported by the server.</div>
                                @endif
                            @else
                                <div class="small text-secondary">Monthly bandwidth usage is not available yet.</div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <button type="button" class="table-card border-0 text-start w-100 h-100 p-4" data-bs-toggle="modal" data-bs-target="#emailAccountsModal" style="cursor:pointer;">
                    <i class="bi bi-envelope fs-3 text-vh"></i>
                    <div class="fw-bold mt-3">Email Accounts</div>
                    <div class="small text-secondary">View, create and delete mailboxes</div>
                    <div class="small text-vh mt-3">Manage email <i class="bi bi-arrow-right"></i></div>
                </button>
            </div>
            <div class="col-md-4">
                <button type="button" class="table-card border-0 text-start w-100 h-100 p-4" data-bs-toggle="modal" data-bs-target="#databasesModal" style="cursor:pointer;">
                    <i class="bi bi-database fs-3 text-vh"></i>
                    <div class="fw-bold mt-3">MySQL Databases</div>
                    <div class="small text-secondary">{{ count($databaseNames) }} {{ count($databaseNames) === 1 ? 'database' : 'databases' }} created</div>
                    @if(!empty($databaseNames))
                        <div class="small fw-semibold mt-2 text-break">{{ implode(', ', array_slice($databaseNames, 0, 2)) }}@if(count($databaseNames) > 2) <span class="text-secondary">+{{ count($databaseNames) - 2 }} more</span>@endif</div>
                    @elseif(isset($databasesError) && $databasesError)
                        <div class="small text-warning mt-2">Database list temporarily unavailable</div>
                    @else
                        <div class="small text-secondary mt-2">No databases created yet</div>
                    @endif
                    <div class="small text-vh mt-3">Manage databases <i class="bi bi-arrow-right"></i></div>
                </button>
            </div>
            <div class="col-md-4">
                <button type="button" class="table-card border-0 text-start w-100 h-100 p-4" data-bs-toggle="modal" data-bs-target="#databaseUsersModal" style="cursor:pointer;">
                    <i class="bi bi-person-gear fs-3 text-vh"></i>
                    <div class="fw-bold mt-3">MySQL Users</div>
                    <div class="small text-secondary">Create users and assign database access</div>
                    <div class="small text-vh mt-3">Manage users <i class="bi bi-arrow-right"></i></div>
                </button>
            </div>
            <div class="col-md-4">
                @if(!$accessUnavailable)
                    <a href="{{ route('dashboard.hosting.cpanel-login', $hosting) }}" class="table-card d-block text-decoration-none text-start w-100 h-100 p-4">
                        <i class="bi bi-box-arrow-up-right fs-3 text-vh"></i>
                        <div class="fw-bold mt-3">Login to cPanel</div>
                        <div class="small text-secondary">Open your hosting control panel securely</div>
                        <div class="small text-vh mt-3">Login to cPanel <i class="bi bi-arrow-right"></i></div>
                    </a>
                @else
                    <div class="table-card w-100 h-100 p-4 opacity-50" aria-disabled="true">
                        <i class="bi bi-box-arrow-up-right fs-3 text-secondary"></i>
                        <div class="fw-bold mt-3">Login to cPanel</div>
                        <div class="small text-secondary">Unavailable while this hosting account is inactive.</div>
                    </div>
                @endif
            </div>
            <div class="col-md-4">
                @if(!$accessUnavailable)
                    <a href="{{ route('dashboard.hosting.cpanel-api-tokens', $hosting) }}" class="table-card d-block text-decoration-none text-start w-100 h-100 p-4">
                        <i class="bi bi-key fs-3 text-vh"></i>
                        <div class="fw-bold mt-3">cPanel API Tokens</div>
                        <div class="small text-secondary">Create, view, rename and revoke API tokens for this hosting account.</div>
                        <div class="small text-vh mt-3">Manage API tokens in cPanel <i class="bi bi-arrow-right"></i></div>
                    </a>
                @else
                    <div class="table-card w-100 h-100 p-4 opacity-50" aria-disabled="true">
                        <i class="bi bi-key fs-3 text-secondary"></i>
                        <div class="fw-bold mt-3">cPanel API Tokens</div>
                        <div class="small text-secondary">Unavailable while this hosting account is inactive.</div>
                    </div>
                @endif
            </div>
            <div class="col-md-4">
                <div class="table-card w-100 h-100 p-4" aria-hidden="true"></div>
            </div>
        </div>

        <div class="modal fade" id="emailAccountsModal" tabindex="-1" aria-labelledby="emailAccountsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div><h5 class="modal-title fw-bold" id="emailAccountsModalLabel">Email Accounts</h5><div class="small text-secondary">Manage mailboxes for {{ $hosting->domain }}</div></div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if(isset($emailAccountsError) && $emailAccountsError)
                            <div class="alert alert-warning small">{{ $emailAccountsError }}</div>
                        @else
                            <div class="table-responsive mb-4">
                                <table class="table align-middle">
                                    <thead><tr><th>Email address</th><th class="text-end">Action</th></tr></thead>
                                    <tbody>
                                    @forelse($emailAccounts as $mailbox)
                                        @php
                                            $mailAddress = is_array($mailbox) ? (string) ($mailbox['email'] ?? $mailbox['email_address'] ?? '') : (string) $mailbox;
                                            if ($mailAddress === '' && is_array($mailbox) && !empty($mailbox['login']) && !empty($mailbox['domain'])) $mailAddress = $mailbox['login'].'@'.$mailbox['domain'];
                                        @endphp
                                        @if($mailAddress !== '')
                                            <tr><td class="small">{{ $mailAddress }}</td><td class="text-end">
                                                @unless($accessUnavailable)
                                                    <form method="POST" action="{{ route('dashboard.hosting.emails.destroy', $hosting) }}" onsubmit="return confirm('Delete this email account? This action cannot be undone.');">
                                                        @csrf @method('DELETE')
                                                        <input type="hidden" name="email_address" value="{{ $mailAddress }}">
                                                        <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                                    </form>
                                                @endunless
                                            </td></tr>
                                        @endif
                                    @empty
                                        <tr><td colspan="2" class="small text-secondary">No email accounts found.</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        @unless($accessUnavailable)
                            <div class="border-top pt-3">
                                <h6 class="fw-bold mb-3">Create email account</h6>
                                <form method="POST" action="{{ route('dashboard.hosting.emails.store', $hosting) }}">
                                    @csrf
                                    <label class="form-label small">Email username</label>
                                    <div class="input-group mb-3"><input class="form-control" name="email" maxlength="64" required pattern="[A-Za-z0-9._+-]+" placeholder="hello"><span class="input-group-text">{{ $hosting->domain }}</span></div>
                                    <label class="form-label small">Password</label>
                                    <input class="form-control mb-3" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                                    <label class="form-label small">Mailbox quota (MB, 0 = unlimited)</label>
                                    <input class="form-control mb-3" type="number" name="quota" min="0" max="100000" value="1024" required>
                                    <button class="btn btn-vh w-100" type="submit">Create email account</button>
                                </form>
                            </div>
                        @endunless
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="databasesModal" tabindex="-1" aria-labelledby="databasesModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div><h5 class="modal-title fw-bold" id="databasesModalLabel">MySQL Databases</h5><div class="small text-secondary">Manage databases for this hosting account</div></div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if(isset($databasesError) && $databasesError)
                            <div class="alert alert-warning small">{{ $databasesError }}</div>
                        @else
                            <div class="table-responsive mb-4"><table class="table align-middle"><thead><tr><th>Database</th><th class="text-end">Action</th></tr></thead><tbody>
                                @forelse($databases as $database)
                                    @php $databaseName = is_array($database) ? (string) ($database['database'] ?? $database['name'] ?? $database['db'] ?? '') : (string) $database; @endphp
                                    @if($databaseName !== '')
                                        <tr><td class="small">{{ $databaseName }}</td><td class="text-end">
                                            @unless($accessUnavailable)
                                                <form method="POST" action="{{ route('dashboard.hosting.databases.destroy', $hosting) }}" onsubmit="return confirm('Delete this database and its data? This action cannot be undone.');">
                                                    @csrf @method('DELETE') <input type="hidden" name="database" value="{{ $databaseName }}">
                                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                                </form>
                                            @endunless
                                        </td></tr>
                                    @endif
                                @empty
                                    <tr><td colspan="2" class="small text-secondary">No databases found.</td></tr>
                                @endforelse
                            </tbody></table></div>
                        @endif
                        @unless($accessUnavailable)
                            <div class="border-top pt-3"><h6 class="fw-bold mb-3">Create database</h6>
                                <form method="POST" action="{{ route('dashboard.hosting.databases.store', $hosting) }}">
                                    @csrf
                                    <label class="form-label small">Database name</label>
                                    <input class="form-control mb-2" name="database" maxlength="40" pattern="[A-Za-z0-9_]+" required placeholder="myapp">
                                    <div class="small text-secondary mb-3">Your cPanel username prefix will be applied automatically.</div>
                                    <button class="btn btn-vh w-100" type="submit">Create database</button>
                                </form>
                            </div>
                        @endunless
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="databaseUsersModal" tabindex="-1" aria-labelledby="databaseUsersModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <div><h5 class="modal-title fw-bold" id="databaseUsersModalLabel">MySQL Users</h5><div class="small text-secondary">Create users and grant access to databases</div></div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if(isset($databaseUsersError) && $databaseUsersError)
                            <div class="alert alert-warning small">{{ $databaseUsersError }}</div>
                        @else
                            <div class="table-responsive mb-4"><table class="table table-sm"><thead><tr><th>Database user</th></tr></thead><tbody>
                                @forelse($databaseUsers as $databaseUser)
                                    @php $databaseUserName = is_array($databaseUser) ? (string) ($databaseUser['user'] ?? $databaseUser['name'] ?? '') : (string) $databaseUser; @endphp
                                    @if($databaseUserName !== '')<tr><td class="small">{{ $databaseUserName }}</td></tr>@endif
                                @empty
                                    <tr><td class="small text-secondary">No database users found.</td></tr>
                                @endforelse
                            </tbody></table></div>
                        @endif
                        @unless($accessUnavailable)
                            <div class="border-top pt-3"><h6 class="fw-bold mb-3">Create MySQL user</h6>
                                <form method="POST" action="{{ route('dashboard.hosting.database-users.store', $hosting) }}">
                                    @csrf
                                    <label class="form-label small">Database user name</label>
                                    <input class="form-control mb-3" name="database_user" maxlength="16" pattern="[A-Za-z0-9_]+" required placeholder="appuser">
                                    <label class="form-label small">Password</label>
                                    <input class="form-control mb-3" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                                    <label class="form-label small">Assign to database</label>
                                    <select class="form-select mb-3" name="database" required><option value="">Select a database</option>
                                        @foreach($databases as $database)
                                            @php $databaseName = is_array($database) ? (string) ($database['database'] ?? $database['name'] ?? $database['db'] ?? '') : (string) $database; @endphp
                                            @if($databaseName !== '')<option value="{{ $databaseName }}">{{ $databaseName }}</option>@endif
                                        @endforeach
                                    </select>
                                    <div class="small text-secondary mb-3">All privileges will be granted on the selected database. cPanel applies your account prefix automatically.</div>
                                    <button class="btn btn-vh w-100" type="submit">Create user and assign privileges</button>
                                </form>
                            </div>
                        @endunless
                    </div>
                </div>
            </div>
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