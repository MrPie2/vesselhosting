@extends('layouts.dashboard')

@section('content')
<h2 class="fw-bold mb-4">Hosting accounts</h2>

<div class="table-card table-responsive">
    <table class="table align-middle mb-0">
        <thead>
            <tr>
                <th class="px-4">Domain</th>
                <th>Customer</th>
                <th>Plan</th>
                <th>Status</th>
                <th>Provisioning</th>
            </tr>
        </thead>
        <tbody>
            @forelse($hosting as $account)
                <tr>
                    <td class="px-4">{{ $account->domain ?: ($account->domainRelation?->domain ?: 'No domain linked') }}</td>
                    <td>{{ $account->user?->email ?? 'Customer unavailable' }}</td>
                    <td>{{ $account->plan?->name ?? 'Plan unavailable' }}</td>
                    <td>{{ $account->status ?: 'Unknown' }}</td>
                    <td>{{ $account->provisioning_status ?: 'Not recorded' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">No hosting accounts found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">
    {{ $hosting->links() }}
</div>
@endsection
