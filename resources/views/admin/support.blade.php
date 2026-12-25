@extends('layouts.dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Support tickets</h2>
        <p class="text-secondary mb-0">Review customer requests, respond to conversations and manage ticket progress.</p>
    </div>
</div>

@if(session('status'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('status') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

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
            <button class="btn btn-light border-0 rounded-3 p-2 d-flex flex-wrap align-items-center justify-content-between gap-2 w-100 text-start" type="button" data-bs-toggle="collapse" data-bs-target="#admin-ticket-details-{{ $ticket->id }}" aria-expanded="false" aria-controls="admin-ticket-details-{{ $ticket->id }}">
                <span class="fw-bold"><i class="bi bi-chat-square-text me-2"></i>{{ $ticket->subject }}</span>
                <span class="d-flex align-items-center gap-2">
                    <span class="badge badge-soft">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
                    <i class="bi bi-chevron-down"></i>
                </span>
            </button>
            <div class="collapse mt-3" id="admin-ticket-details-{{ $ticket->id }}">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                <div class="small text-secondary">{{ $ticket->user?->name ?: 'Customer' }} · {{ $ticket->user?->email }}</div>
                <div class="small text-secondary">{{ $ticket->created_at?->format('M d, Y · g:i A') }}</div>
            </div>
            <div class="small mb-3">
                <span class="text-secondary">Type:</span> {{ ucfirst($ticket->type) }}
                <span class="mx-2 text-secondary">|</span>
                <span class="text-secondary">Hosting:</span> {{ $ticket->hosting?->domain ?: 'Hosting account unavailable' }}
            </div>

            <div class="small text-secondary mb-2"><i class="bi bi-chat-dots me-1"></i>{{ $ticket->messages->count() + 1 }} messages</div>
            <div class="rounded-3 p-3 mb-2 border" style="background:#fff;color:#212529">
                <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                    <span class="small fw-semibold">{{ $ticket->user?->name ?: 'Customer' }} · Original request</span>
                    <span class="small text-secondary">{{ $ticket->created_at?->format('M d, Y · g:i A') }}</span>
                </div>
                <div style="white-space:pre-wrap">{{ $ticket->message }}</div>
            </div>
            @foreach($ticket->messages as $reply)
                <div class="rounded-3 p-3 mb-2 {{ $reply->sender_role === 'admin' ? 'border' : 'border' }}" style="{{ $reply->sender_role === 'admin' ? 'background:#f5f0ff;color:#4b2a7b;border-color:#e7dcff' : 'background:#fff;color:#212529' }}">
                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                        <span class="small fw-semibold">
                            @if($reply->sender_role === 'admin')
                                Vesselhost Support{{ $reply->sender?->name ? ' · '.$reply->sender->name : '' }}
                            @else
                                {{ $reply->sender?->name ?: 'Customer' }}
                            @endif
                        </span>
                        <span class="small text-secondary">{{ $reply->created_at?->format('M d, Y · g:i A') }}</span>
                    </div>
                    <div style="white-space:pre-wrap">{{ $reply->message }}</div>
                </div>
            @endforeach

            @if($ticket->status !== 'closed')
                <form method="POST" action="{{ route('admin.support.reply', $ticket) }}" class="mt-3">
                    @csrf
                    <label class="form-label small fw-semibold" for="admin-reply-{{ $ticket->id }}">Reply to customer</label>
                    <textarea id="admin-reply-{{ $ticket->id }}" name="message" class="form-control mb-2" rows="3" minlength="2" maxlength="5000" placeholder="Write your response..." required></textarea>
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-vh btn-sm"><i class="bi bi-send me-1"></i> Send reply</button>
                    </div>
                </form>
            @else
                <div class="small text-secondary mt-3"><i class="bi bi-lock me-1"></i> This ticket is closed. Reopen it to continue the conversation.</div>
            @endif

            <form method="POST" action="{{ route('admin.support.update', $ticket) }}" class="d-flex flex-wrap align-items-center gap-2 border-top pt-3 mt-3">
                @csrf
                @method('PATCH')
                <label class="small fw-semibold" for="ticket-status-{{ $ticket->id }}">Ticket status</label>
                <select id="ticket-status-{{ $ticket->id }}" name="status" class="form-select form-select-sm" style="max-width:190px">
                    @foreach(['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $value => $label)
                        <option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-outline-dark">Update status</button>
            </form>
            </div>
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
