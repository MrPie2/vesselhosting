@extends('layouts.dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Domain management</h2>
        <p class="text-secondary mb-0">Registration ownership, registrar processing and DNS are tracked separately.</p>
    </div>
</div>

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="table-card table-responsive">
<table class="table align-middle mb-0">
    <thead>
        <tr>
            <th class="px-4">Domain</th>
            <th>Customer</th>
            <th>Source</th>
            <th>Registration</th>
            <th>DNS</th>
            <th>Expiry</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    @forelse($domains as $domain)
        @php
            $source = $domain->ownership_source ?: 'unknown';
            $registration = $domain->registration_status ?: 'unknown';
            $dns = $domain->dns_status ?: 'not_configured';
            $registrationColor = match($registration) {
                'registered', 'not_required' => 'success',
                'failed', 'transfer_failed' => 'danger',
                'processing', 'pending', 'transfer_pending', 'transfer_requires_action' => 'warning',
                default => 'secondary',
            };
            $dnsColor = match($dns) {
                'active' => 'success',
                'failed' => 'danger',
                'pending', 'propagating', 'submitted' => 'warning',
                default => 'secondary',
            };
        @endphp
        <tr>
            <td class="px-4 fw-semibold">{{ $domain->domain }}</td>
            <td>{{ $domain->user?->email ?? '—' }}</td>
            <td>{{ ucfirst(str_replace('_', ' ', $source)) }}</td>
            <td>
                <span class="badge text-bg-{{ $registrationColor }}">{{ ucfirst(str_replace('_', ' ', $registration)) }}</span>
                @if($domain->registration_error)
                    <div class="small text-danger mt-1" style="max-width:280px;white-space:normal">{{ $domain->registration_error }}</div>
                @endif
                @if($domain->registration_attempts)
                    <div class="small text-secondary mt-1">Attempts: {{ $domain->registration_attempts }}</div>
                @endif
            </td>
            <td><span class="badge text-bg-{{ $dnsColor }}">{{ ucfirst(str_replace('_', ' ', $dns)) }}</span></td>
            <td>{{ $domain->expiry_date?->format('M d, Y') ?: '—' }}</td>
            <td>
                <div class="d-flex flex-wrap gap-1">
                    @if($source === 'vesselhost' && in_array($registration, ['failed', 'pending', 'processing'], true))
                        <form method="POST" action="{{ route('admin.domains.retry-registration', $domain) }}" onsubmit="return confirm('Retry registration of {{ $domain->domain }} through ResellerClub?')">
                            @csrf
                            <button class="btn btn-sm btn-outline-warning" type="submit">Retry registration</button>
                        </form>
                    @endif
                    @if($source === 'unknown')
                        <form method="POST" action="{{ route('admin.domains.mark-external', $domain) }}" onsubmit="return confirm('Confirm that {{ $domain->domain }} is already registered with another provider?')">
                            @csrf
                            <button class="btn btn-sm btn-outline-secondary" type="submit">Mark external</button>
                        </form>
                    @endif
                </div>
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="p-5 text-center text-secondary">No domains have been added yet.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="mt-3">{{ $domains->links() }}</div>
@endsection
