@extends('layouts.dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Hosting account information</h2>
        <p class="text-secondary mb-0">{{ $hosting->domain }} · {{ $hosting->username }}</p>
    </div>
    <a href="{{ route('admin.hosting') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to hosting</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body">
            <div class="small text-secondary mb-1">cPanel username</div>
            <div class="fw-bold">{{ $hosting->username ?: 'Not available' }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body">
            <div class="small text-secondary mb-1">Primary domain</div>
            <div class="fw-bold text-break">{{ $hosting->domain ?: 'Not available' }}</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body">
            <div class="small text-secondary mb-1">Server</div>
            <div class="fw-bold">{{ $hosting->server_hostname ?: 'Default WHM server' }}</div>
        </div></div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3 p-lg-4">
        <h5 class="fw-bold mb-3">WHM account summary</h5>
        <pre class="bg-body-tertiary rounded-3 p-3 small mb-0" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ json_encode($whm, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-3 p-lg-4">
        <h5 class="fw-bold mb-3">ResellerClub domain information</h5>
        @if(is_array($registrar) && isset($registrar['lookup_error']))
            <div class="alert alert-warning mb-0">{{ $registrar['lookup_error'] }}</div>
        @elseif($registrar)
            <pre class="bg-body-tertiary rounded-3 p-3 small mb-0" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ json_encode($registrar, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        @else
            <p class="text-secondary mb-0">No registrar information is available.</p>
        @endif
    </div>
</div>
@endsection
