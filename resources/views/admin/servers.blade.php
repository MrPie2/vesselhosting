@extends('layouts.dashboard')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Server Management</h2>
        <p class="text-secondary mb-0">Monitor and manage the hosting infrastructure connected to Vesselhost.</p>
    </div>
    <button class="btn btn-vh" data-bs-toggle="modal" data-bs-target="#addServerModal"><i class="bi bi-plus-lg me-1"></i> Add server</button>
</div>

@if($connectionError)
    <div class="alert alert-warning rounded-4">
        <div class="fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i> WHM connection unavailable</div>
        <div class="small mt-1">{{ $connectionError }}</div>
        <div class="small mt-2">Check the WHM hostname, username, API token and reseller privileges in the production .env file. No credentials are displayed here.</div>
    </div>
@endif

@if($currentServer)
<div class="table-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
        <div>
            <div class="small text-uppercase text-secondary fw-semibold">Connected WHM server</div>
            <h4 class="fw-bold mb-1">{{ $currentServer['name'] }}</h4>
            <div class="small text-secondary">{{ $currentServer['hostname'] }} · {{ $currentServer['os'] }}</div>
        </div>
        <span class="badge text-bg-success"><i class="bi bi-check-circle-fill me-1"></i> WHM API connected</span>
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            ['cPanel & WHM', $currentServer['cpanel'], 'bi-server'],
            ['CPU load (1 / 5 / 15 min)', is_array($currentServer['load']) ? implode(' / ', array_map(fn($v) => is_scalar($v) ? $v : '', array_values($currentServer['load']))) : 'Not returned', 'bi-cpu'],
            ['RAM usage', 'Agent required', 'bi-memory'],
            ['Disk usage', 'Agent required', 'bi-hdd'],
        ] as [$label,$value,$icon])
        <div class="col-6 col-xl-3"><div class="stat-card h-100"><div class="stat-icon"><i class="bi {{ $icon }}"></i></div><div class="small text-secondary mt-3">{{ $label }}</div><div class="fw-bold mb-0" style="overflow-wrap:anywhere">{{ $value }}</div></div></div>
        @endforeach
    </div>

    <div class="alert alert-info rounded-4 small mb-4">
        WHM is now the source for the server identity, public IP address, cPanel version and load information shown here. Physical RAM capacity/usage and filesystem capacity/usage are not exposed by the basic reseller WHM endpoints being used. We will retrieve those securely through the mPanel server agent rather than display misleading figures from the Laravel host or an individual cPanel account.
    </div>

    <div class="row g-3 small">
        <div class="col-md-4"><span class="text-secondary d-block">Hostname</span><strong>{{ $currentServer['hostname'] }}</strong></div>
        <div class="col-md-4"><span class="text-secondary d-block">Server IP</span><strong>{{ $currentServer['ip'] }}</strong></div>
        <div class="col-md-4"><span class="text-secondary d-block">Operating system</span><strong>{{ $currentServer['os'] }}</strong></div>
        <div class="col-md-4"><span class="text-secondary d-block">Kernel</span><strong>{{ $currentServer['kernel'] }}</strong></div>
        <div class="col-md-4"><span class="text-secondary d-block">Apache</span><strong>{{ $currentServer['apache'] }}</strong></div>
        <div class="col-md-4"><span class="text-secondary d-block">MySQL / MariaDB</span><strong>{{ $currentServer['mysql'] }}</strong></div>
        <div class="col-md-4"><span class="text-secondary d-block">Last checked</span><strong>{{ $currentServer['checked_at']->format('d M Y, H:i:s') }}</strong></div>
    </div>
</div>
@else
    <div class="table-card p-4 mb-4 text-center">
        <i class="bi bi-plug display-5 text-secondary"></i>
        <h5 class="fw-bold mt-3">Connect your WHM server</h5>
        <p class="text-secondary mb-0">Vesselhost could not retrieve server information. Confirm the WHM API settings in the production .env file and ensure the API token has the Basic System Information privilege.</p>
    </div>
@endif

<div class="table-card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3"><div><h4 class="fw-bold mb-1">Registered servers</h4><p class="text-secondary small mb-0">Additional WHM servers and infrastructure prepared for future mPanel agent connectivity.</p></div><span class="badge text-bg-light">{{ $servers->total() }} total</span></div>
    @if($servers->isEmpty())
        <div class="text-center py-4"><i class="bi bi-hdd-network display-5 text-secondary"></i><h5 class="fw-bold mt-3">No additional servers yet</h5><p class="text-secondary mb-0">Add another WHM, DNS, storage or other infrastructure server here.</p></div>
    @else
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Server</th><th>Role</th><th>Provider</th><th>Address</th><th>Status</th></tr></thead><tbody>
        @foreach($servers as $server)
        <tr><td><strong>{{ $server->name }}</strong><div class="small text-secondary">{{ $server->hostname ?: 'Hostname not set' }}</div></td><td>{{ ucfirst($server->role) }}</td><td>{{ $server->provider ?: '—' }}</td><td>{{ $server->ip_address ?: '—' }}</td><td><span class="badge text-bg-secondary">Pending connection</span></td></tr>
        @endforeach
        </tbody></table></div>
        <div class="mt-3">{{ $servers->links() }}</div>
    @endif
</div>

<div class="modal fade" id="addServerModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('admin.servers.store') }}">@csrf
    <div class="modal-header"><h5 class="modal-title fw-bold">Add a server</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label">Server name</label><input class="form-control" name="name" required maxlength="120" placeholder="e.g. Vesselhost WHM 02"></div>
        <div class="mb-3"><label class="form-label">Hostname</label><input class="form-control" name="hostname" maxlength="255" placeholder="server.example.com"></div>
        <div class="mb-3"><label class="form-label">IP address</label><input class="form-control" name="ip_address" placeholder="IPv4 or IPv6"></div>
        <div class="mb-3"><label class="form-label">Server role</label><select class="form-select" name="role" required><option value="whm">WHM / cPanel</option><option value="web">Web / Application</option><option value="dns">DNS</option><option value="database">Database</option><option value="storage">Storage</option><option value="backup">Backup</option><option value="other">Other</option></select></div>
        <div class="mb-3"><label class="form-label">Provider</label><input class="form-control" name="provider" maxlength="120" placeholder="e.g. data centre or hosting provider"></div>
        <div><label class="form-label">Notes</label><textarea class="form-control" name="notes" rows="2" maxlength="2000" placeholder="Optional notes"></textarea></div>
        <div class="alert alert-warning small mt-3 mb-0">This adds the server to the registry. Its WHM API credentials and mPanel agent connection will be configured separately; no credentials are stored by this form.</div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-vh"><i class="bi bi-plus-lg me-1"></i> Add server</button></div>
</form></div></div></div>
@endsection
