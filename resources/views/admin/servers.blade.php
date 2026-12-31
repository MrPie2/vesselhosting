@extends('layouts.dashboard')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Server Management</h2>
        <p class="text-secondary mb-0">Infrastructure inventory and resource visibility for Vesselhost.</p>
    </div>
    <button class="btn btn-vh" data-bs-toggle="modal" data-bs-target="#addServerModal"><i class="bi bi-plus-lg me-1"></i> Add server</button>
</div>

<div class="alert alert-info rounded-4 d-flex gap-2 align-items-start">
    <i class="bi bi-info-circle fs-5"></i>
    <div><strong>Current application host</strong><br><span class="small">These figures are read from the machine/container running the Vesselhost web application. On shared hosting or containerized hosting, they may represent the allocated environment rather than the full physical node. Additional servers remain pending until an authenticated monitoring agent is connected.</span></div>
</div>

<div class="table-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
        <div><div class="small text-uppercase text-secondary fw-semibold">Live environment</div><h4 class="fw-bold mb-1">{{ $currentServer['name'] }}</h4><div class="small text-secondary">{{ $currentServer['ip'] ?: 'IP unavailable' }} · {{ $currentServer['os'] }}</div></div>
        <span class="badge text-bg-success"><i class="bi bi-circle-fill me-1" style="font-size:7px"></i> Web runtime reachable</span>
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            ['CPU cores', $currentServer['cpu_cores'] ? number_format($currentServer['cpu_cores']) : 'Unavailable', 'bi-cpu'],
            ['RAM', $currentServer['ram_total'] ? number_format($currentServer['ram_percent'],1).'%' : 'Unavailable', 'bi-memory'],
            ['Disk used', $currentServer['disk_total'] ? number_format($currentServer['disk_percent'],1).'%' : 'Unavailable', 'bi-hdd'],
            ['Uptime', $currentServer['uptime'] ?: 'Unavailable', 'bi-clock-history'],
        ] as [$label,$value,$icon])
        <div class="col-6 col-xl-3"><div class="stat-card h-100"><div class="stat-icon"><i class="bi {{ $icon }}"></i></div><div class="small text-secondary mt-3">{{ $label }}</div><div class="h4 fw-bold mb-0">{{ $value }}</div></div></div>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="d-flex justify-content-between mb-2"><strong>Memory usage</strong><span class="small text-secondary">@if($currentServer['ram_total']){{ number_format($currentServer['ram_used']/1073741824,2) }} GB / {{ number_format($currentServer['ram_total']/1073741824,2) }} GB @else Not available @endif</span></div>
            <div class="progress rounded-pill" style="height:10px"><div class="progress-bar" role="progressbar" style="width:{{ $currentServer['ram_percent'] ?? 0 }}%" aria-valuenow="{{ $currentServer['ram_percent'] ?? 0 }}" aria-valuemin="0" aria-valuemax="100"></div></div>
        </div>
        <div class="col-lg-6">
            <div class="d-flex justify-content-between mb-2"><strong>Disk usage</strong><span class="small text-secondary">@if($currentServer['disk_total']){{ number_format($currentServer['disk_used']/1073741824,2) }} GB used / {{ number_format($currentServer['disk_total']/1073741824,2) }} GB @else Not available @endif</span></div>
            <div class="progress rounded-pill" style="height:10px"><div class="progress-bar" role="progressbar" style="width:{{ $currentServer['disk_percent'] ?? 0 }}%" aria-valuenow="{{ $currentServer['disk_percent'] ?? 0 }}" aria-valuemin="0" aria-valuemax="100"></div></div>
        </div>
    </div>

    <hr class="my-4">
    <div class="row g-3 small">
        <div class="col-md-4"><span class="text-secondary d-block">Hostname</span><strong>{{ $currentServer['hostname'] }}</strong></div>
        <div class="col-md-4"><span class="text-secondary d-block">Operating system</span><strong>{{ $currentServer['os'] }} ({{ $currentServer['architecture'] }})</strong></div>
        <div class="col-md-4"><span class="text-secondary d-block">PHP version</span><strong>{{ $currentServer['php'] }}</strong></div>
        <div class="col-md-4"><span class="text-secondary d-block">Web server</span><strong>{{ $currentServer['web_server'] }}</strong></div>
        <div class="col-md-4"><span class="text-secondary d-block">Load average (1 / 5 / 15 min)</span><strong>{{ $currentServer['load'] ? implode(' / ', $currentServer['load']) : 'Unavailable' }}</strong></div>
        <div class="col-md-4"><span class="text-secondary d-block">Last checked</span><strong>{{ $currentServer['checked_at']->format('d M Y, H:i:s') }}</strong></div>
    </div>
</div>

<div class="table-card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3"><div><h4 class="fw-bold mb-1">Registered servers</h4><p class="text-secondary small mb-0">Servers prepared for future mPanel agent connectivity.</p></div><span class="badge text-bg-light">{{ $servers->total() }} total</span></div>
    @if($servers->isEmpty())
        <div class="text-center py-4"><i class="bi bi-hdd-network display-5 text-secondary"></i><h5 class="fw-bold mt-3">No additional servers yet</h5><p class="text-secondary mb-0">Add your WHM, DNS, storage or other infrastructure servers here.</p></div>
    @else
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Server</th><th>Role</th><th>Provider</th><th>Address</th><th>Status</th></tr></thead><tbody>
        @foreach($servers as $server)
        <tr><td><strong>{{ $server->name }}</strong><div class="small text-secondary">{{ $server->hostname ?: 'Hostname not set' }}</div></td><td>{{ ucfirst($server->role) }}</td><td>{{ $server->provider ?: '—' }}</td><td>{{ $server->ip_address ?: '—' }}</td><td><span class="badge text-bg-secondary">Pending agent</span></td></tr>
        @endforeach
        </tbody></table></div>
        <div class="mt-3">{{ $servers->links() }}</div>
    @endif
</div>

<div class="modal fade" id="addServerModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('admin.servers.store') }}">@csrf
    <div class="modal-header"><h5 class="modal-title fw-bold">Add a server</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label">Server name</label><input class="form-control" name="name" required maxlength="120" placeholder="e.g. Vesselhost WHM 01"></div>
        <div class="mb-3"><label class="form-label">Hostname</label><input class="form-control" name="hostname" maxlength="255" placeholder="server.example.com"></div>
        <div class="mb-3"><label class="form-label">IP address</label><input class="form-control" name="ip_address" placeholder="IPv4 or IPv6"></div>
        <div class="mb-3"><label class="form-label">Server role</label><select class="form-select" name="role" required><option value="web">Web / Application</option><option value="whm">WHM / cPanel</option><option value="dns">DNS</option><option value="database">Database</option><option value="storage">Storage</option><option value="backup">Backup</option><option value="other">Other</option></select></div>
        <div class="mb-3"><label class="form-label">Provider</label><input class="form-control" name="provider" maxlength="120" placeholder="e.g. mPanel, VPS provider, data centre"></div>
        <div><label class="form-label">Notes</label><textarea class="form-control" name="notes" rows="2" maxlength="2000" placeholder="Optional notes"></textarea></div>
        <div class="alert alert-warning small mt-3 mb-0">This registers the server in Vesselhost only. It does not connect over SSH, install an agent or provision workloads yet.</div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-vh"><i class="bi bi-plus-lg me-1"></i> Add server</button></div>
</form></div></div></div>
@endsection
