@extends('layouts.dashboard')
@section('content')
<div class="mb-4">
    <h2 class="fw-bold mb-1">Support</h2>
    <p class="text-secondary mb-0">View your support requests and track their progress.</p>
</div>

<div class="table-card p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold mb-0">Your support tickets</h5>
        <a href="{{ route('dashboard.hosting') }}" class="btn btn-vh btn-sm">Get support for a hosting account</a>
    </div>
    @forelse($tickets as $ticket)
        <div class="border rounded-3 p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <div class="fw-semibold">{{ $ticket->subject }}</div>
                <span class="badge badge-soft">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
            </div>
            <div class="small text-secondary mt-1">
                {{ $ticket->hosting?->domain ?: 'Hosting account' }} · {{ ucfirst($ticket->type) }} · {{ $ticket->created_at?->format('M d, Y') }}
            </div>
            <p class="mb-0 mt-3" style="white-space:pre-wrap">{{ $ticket->message }}</p>
        </div>
    @empty
        <div class="text-center text-secondary py-5">
            <i class="bi bi-chat-square-text fs-1 d-block mb-2"></i>
            You haven't submitted any support tickets yet.
            <div class="mt-3"><a href="{{ route('dashboard.hosting') }}" class="btn btn-outline-dark btn-sm rounded-3">Go to your hosting accounts</a></div>
        </div>
    @endforelse
    <div class="mt-3">{{ $tickets->links() }}</div>
</div>
@endsection
