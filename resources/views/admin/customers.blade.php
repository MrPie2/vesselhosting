@extends('layouts.dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Customers</h2>
        <p class="text-secondary mb-0">Search customers and open their complete account records.</p>
    </div>
    <span class="badge text-bg-light">{{ $customers->total() }} customers</span>
</div>

<form method="GET" action="{{ route('admin.customers') }}" class="table-card p-3 mb-3">
    <div class="input-group">
        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
        <input class="form-control border-start-0" type="search" name="search" value="{{ $search }}" placeholder="Search by customer name or email">
        @if($search !== '')
            <a class="btn btn-outline-secondary" href="{{ route('admin.customers') }}">Clear</a>
        @endif
        <button class="btn btn-primary" type="submit">Search</button>
    </div>
</form>

<div class="table-card table-responsive">
    <table class="table align-middle mb-0">
        <thead><tr><th class="px-4">Customer</th><th>Email</th><th>Hosting</th><th>Domains</th><th>Orders / invoices</th><th>Joined</th><th></th></tr></thead>
        <tbody>
        @forelse($customers as $customer)
            <tr>
                <td class="px-4 fw-semibold">{{ $customer->name }}</td>
                <td>{{ $customer->email }}</td>
                <td>{{ $customer->hostings_count }}</td>
                <td>{{ $customer->domains_count }}</td>
                <td>{{ $customer->orders_count }}</td>
                <td>{{ $customer->created_at?->format('M d, Y') ?: '—' }}</td>
                <td><a class="btn btn-sm btn-primary rounded-3" href="{{ route('admin.customers.show', $customer) }}">Manage</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="p-5 text-center text-secondary">No customers matched your search.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $customers->links() }}</div>
@endsection
