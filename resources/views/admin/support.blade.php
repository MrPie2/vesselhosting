@extends('layouts.dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Support tickets</h2>
        <p class="text-secondary mb-0">Review customer requests and manage their progress.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach([
        ['Open', $ticketCounts['open'], 'bi-inbox'],
        ['In progress', $ticketCounts['in_progress'], 'bi-hourglass-split'],
        ['Resolved', $ticketCounts['resolved'], 'bi-check-circle'],
        ['Closed', $ticketCounts['closed'], 'bi-archive']
    ] as $stat)
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi {{ $stat[2] }}"></i></div>
                <div class="small text-secondary mt-3">{{ $stat[0] }}</div>
                <div class="h3 fw-bold mb-0">{{ $stat[1] }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="table-card p-3 p-lg-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">All customer tickets</h5>
        <span class="small text-secondary">{{ $tickets->total() }} total</span>
    </div>
    @forelse($tickets as $ticket)
        <div class="border rounded-3 p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                <div>
                    <div class="fw-bold">{{ $ticket->subject }}</div>
                    <div class="small text-secondary">
                        {{ $ticket->user?->name ?: 'Customer' }} · {{ $ticket->user?->email }}
                    </div>
                </div>
                <div class="small text-secondary">{{ $ticket->created_at?->format('M d, Y · g:i A') }}</div>
            </div>
            <div class="small mb-2">
                <span class="text-secondary">Type:</span> {{ ucfirst($ticket->type) }}
                <span class="mx-2 text-secondary">|</span>
                <span class="text-secondary">Hosting:</span> {{ $ticket->hosting?->domain ?: 'Hosting account unavailable' }}
            </div>
            <div class="bg-light rounded-3 p-3 mb-3" style="white-space:pre-wrap">{{ $ticket->message }}</div>
            <form method="POST" action="{{ route('admin.support.update', $ticket) }}" class="d-flex flex-wrap align-items-center gap-2">
                @csrf
                @method('PATCH')
                <label class="small fw-semibold" for="ticket-status-{{ $ticket->id }}">Ticket status</label>
                <select id="ticket-status-{{ $ticket->id }}" name="status" class="form-select form-select-sm" style="max-width:190px">
                    @foreach(['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $value => $label)
                        <option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-vh">Update status</button>
            </form>
        </div>
    @empty
        <div class="text-center text-secondary py-5">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            No support tickets have been submitted.
        </div>
    @endforelse
    <div class="mt-3">{{ $tickets->links() }}</div>
</div>
@endsection
