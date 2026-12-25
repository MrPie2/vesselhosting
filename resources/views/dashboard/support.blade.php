@extends('layouts.dashboard')
@section('content')
<div class="mb-4">
    <h2 class="fw-bold mb-1">Support</h2>
    <p class="text-secondary mb-0">View your support requests, reply to our team and track their progress.</p>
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

<div class="table-card p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold mb-0">Your support tickets</h5>
        <button type="button" class="btn btn-vh btn-sm" data-bs-toggle="modal" data-bs-target="#supportRequestModal">
            <i class="bi bi-headset me-1"></i> Get support
        </button>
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

            <div class="mt-3">
                <button class="btn btn-light border rounded-3 btn-sm d-flex align-items-center justify-content-between w-100 text-start mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#customer-ticket-conversation-{{ $ticket->id }}" aria-expanded="false" aria-controls="customer-ticket-conversation-{{ $ticket->id }}">
                    <span class="small fw-semibold"><i class="bi bi-chat-square-text me-2"></i>Conversation <span class="text-secondary fw-normal">({{ $ticket->messages->count() + 1 }} messages)</span></span>
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="collapse" id="customer-ticket-conversation-{{ $ticket->id }}">
                <div class="rounded-3 p-3 mb-2 border" style="background:#fff;color:#212529">
                    <div class="d-flex justify-content-between gap-2 mb-2">
                        <span class="small fw-semibold">You · Original request</span>
                        <span class="small text-secondary">{{ $ticket->created_at?->format('M d, Y · g:i A') }}</span>
                    </div>
                    <div style="white-space:pre-wrap">{{ $ticket->message }}</div>
                </div>
                @foreach($ticket->messages as $reply)
                    <div class="rounded-3 p-3 mb-2 {{ $reply->sender_role === 'admin' ? 'border' : 'border' }}" style="{{ $reply->sender_role === 'admin' ? 'background:#f5f0ff;color:#4b2a7b;border-color:#e7dcff' : 'background:#fff;color:#212529' }}">
                        <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                            <span class="small fw-semibold">{{ $reply->sender_role === 'admin' ? 'Vesselhost Support' : 'You' }}</span>
                            <span class="small text-secondary">{{ $reply->created_at?->format('M d, Y · g:i A') }}</span>
                        </div>
                        <div style="white-space:pre-wrap">{{ $reply->message }}</div>
                    </div>
                @endforeach
                </div>
            </div>

            @if($ticket->status !== 'closed')
                <form method="POST" action="{{ route('dashboard.support.reply', $ticket) }}" class="mt-3">
                    @csrf
                    <label class="form-label small fw-semibold" for="reply-{{ $ticket->id }}">Your reply</label>
                    <textarea id="reply-{{ $ticket->id }}" name="message" class="form-control mb-2" rows="3" minlength="2" maxlength="5000" placeholder="Write a reply..." required></textarea>
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-vh btn-sm"><i class="bi bi-send me-1"></i> Send reply</button>
                    </div>
                </form>
            @else
                <div class="small text-secondary mt-3"><i class="bi bi-lock me-1"></i> This ticket is closed. Replies are disabled.</div>
            @endif
        </div>
    @empty
        <div class="text-center text-secondary py-5">
            <i class="bi bi-chat-square-text fs-1 d-block mb-2"></i>
            You haven't submitted any support tickets yet.
            <div class="mt-3">
                <button type="button" class="btn btn-outline-dark btn-sm rounded-3" data-bs-toggle="modal" data-bs-target="#supportRequestModal">Submit a support request</button>
            </div>
        </div>
    @endforelse
    <div class="mt-3">{{ $tickets->links() }}</div>
</div>

<div class="modal fade" id="supportRequestModal" tabindex="-1" aria-labelledby="supportRequestModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header px-4 pt-4">
                <div>
                    <h5 class="modal-title fw-bold" id="supportRequestModalLabel">How can we help?</h5>
                    <p class="small text-secondary mb-0">Send a request to the Vesselhost support team.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 pb-4">
                @php
                    $supportableHostings = $hostings->filter(fn ($hosting) =>
                        strtolower((string) $hosting->status) !== 'terminated'
                        && strtolower((string) $hosting->provisioning_status) !== 'terminated'
                    );
                @endphp
                @if($supportableHostings->isNotEmpty())
                    <form method="POST" action="{{ route('dashboard.support.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="supportHosting" class="form-label fw-semibold">Hosting account</label>
                            <select class="form-select" id="supportHosting" name="hosting_id" required>
                                <option value="">Select the hosting account</option>
                                @foreach($supportableHostings as $hosting)
                                    <option value="{{ $hosting->id }}" @selected(old('hosting_id') == $hosting->id)>
                                        {{ $hosting->domain ?: 'Hosting account #'.$hosting->id }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="supportSubject" class="form-label fw-semibold">Subject</label>
                            <input type="text" class="form-control" id="supportSubject" name="subject" maxlength="180" value="{{ old('subject') }}" placeholder="Briefly describe the issue" required>
                        </div>
                        <div class="mb-4">
                            <label for="supportMessage" class="form-label fw-semibold">Message</label>
                            <textarea class="form-control" id="supportMessage" name="message" rows="5" minlength="10" maxlength="5000" placeholder="Explain how we can help you..." required>{{ old('message') }}</textarea>
                            <div class="form-text">Please include any relevant details that will help our team resolve your request.</div>
                        </div>
                        <button type="submit" class="btn btn-vh w-100"><i class="bi bi-send me-1"></i> Submit support request</button>
                    </form>
                @else
                    <div class="text-center py-4">
                        <i class="bi bi-info-circle fs-2 text-secondary"></i>
                        <p class="mt-3 mb-0">You need an active or pending hosting account to submit a support request. If you need help with an existing order, please contact us through the contact details on our website.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
