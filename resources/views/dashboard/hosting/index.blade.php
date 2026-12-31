@extends('layouts.dashboard')
@section('content')
<div class="mb-4"><h2 class="fw-bold mb-1">Hosting</h2><p class="text-secondary mb-0">Your cPanel hosting accounts and provisioning status.</p></div>
@if ($errors->has('cpanel_login'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ $errors->first('cpanel_login') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
<div class="row g-3">@forelse($hostings as $hosting)
    @php
        $accountStatus = strtolower((string) $hosting->status);
        $provisioningStatus = strtolower((string) $hosting->provisioning_status);
        $accessUnavailable = in_array($accountStatus, ['suspended', 'terminated'], true)
            || $provisioningStatus === 'terminated';
    @endphp
    <div class="col-lg-6">
    <div class="table-card p-4"><div class="d-flex justify-content-between">
        <div><div class="fw-bold">{{ $hosting->domain ?: 'Hosting account' }}</div>
        <div class="small text-secondary">{{ $hosting->plan?->name }}</div>
    </div><span class="badge badge-soft">{{ ucfirst($hosting->status) }}</span></div>
    <hr><div class="row small"><div class="col-6 text-secondary">Username</div>
    <div class="col-6 text-end">{{ $hosting->username ?: 'Provisioning…' }}</div>
    <div class="col-6 text-secondary mt-2">Server</div><div class="col-6 text-end mt-2">
        {{ $hosting->server_hostname ?: 'Pending' }}</div></div>
        @unless($accessUnavailable)
            <a class="btn btn-vh w-100 mt-4" href="{{ route('dashboard.hosting.show',$hosting) }}">Manage hosting</a>
            <a class="btn btn-secondary w-100 mt-3" target="_blank" rel="noopener" href="{{ route('dashboard.hosting.cpanel-login', $hosting) }}">Login to cPanel</a>
        @else
            <div class="alert alert-secondary small mt-4 mb-0">
                @if($accountStatus === 'terminated' || $provisioningStatus === 'terminated')
                    This hosting account has been terminated. Account management and cPanel access are unavailable.
                @else
                    This hosting account is suspended. Account management and cPanel access are unavailable until it is reactivated.
                @endif
            </div>
        @endunless
    </div>
    </div>@empty<div class="col-12"><div class="table-card p-5 text-center text-secondary">No hosting accounts yet.</div>
</div>@endforelse</div>
@endsection