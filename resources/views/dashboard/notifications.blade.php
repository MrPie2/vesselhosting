@extends('layouts.dashboard')
@section('content')
@php($isAdmin = auth()->user()->role === 'admin')
@php($readAllRoute = $isAdmin ? 'admin.notifications.read-all' : 'dashboard.notifications.read-all')
@php($readRoute = $isAdmin ? 'admin.notifications.read' : 'dashboard.notifications.read')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Notifications</h2>
        <p class="text-secondary mb-0">Updates about your Vesselhost account and announcements.</p>
    </div>
    @if(auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route($readAllRoute) }}">@csrf
            <button class="btn btn-outline-dark btn-sm"><i class="bi bi-check2-all me-1"></i> Mark all as read</button>
        </form>
    @endif
</div>
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
<div class="table-card p-3 p-lg-4">
    @forelse($notifications as $notification)
        @php($data = $notification->data)
        @php($notificationTitle = strtolower((string) ($data['title'] ?? '')))
        @php($notificationMessage = strtolower((string) ($data['message'] ?? '')))
        @php($notificationUrl = (string) ($data['url'] ?? ''))
        @php($isSuspensionRequest = ($data['type'] ?? '') === 'suspension_request'
            || str_contains($notificationTitle, 'suspend')
            || str_contains($notificationMessage, 'suspend')
            || str_contains($notificationUrl, 'focus_hosting='))
        <div class="d-flex gap-3 border-bottom py-3 {{ $notification->read_at ? '' : 'bg-light rounded-3 px-3' }}">
            <span class="rounded-circle d-grid place-items-center flex-shrink-0" style="width:42px;height:42px;background:#f5f0ff;color:#6f42c1"><i class="bi bi-bell"></i></span>
            <div class="flex-grow-1 min-width-0">
                <a href="{{ route($readRoute, $notification->id) }}" class="d-block text-decoration-none text-reset">
                    <span class="d-flex justify-content-between gap-2">
                        <strong>{{ $data['title'] ?? 'Vesselhost notification' }}</strong>
                        @unless($notification->read_at)<span class="badge text-bg-primary">New</span>@endunless
                    </span>
                    <span class="d-block text-secondary small mt-1">{{ $data['message'] ?? '' }}</span>
                    <span class="d-block text-secondary mt-2" style="font-size:.75rem">{{ $notification->created_at?->format('M d, Y · g:i A') }}</span>
                </a>

                @if($isSuspensionRequest)
                    @php($actionUrl = $notificationUrl !== '' ? $notificationUrl : '/admin/hosting')
                    <div class="mt-3">
                        <a href="{{ url($actionUrl) }}" class="btn btn-primary btn-sm px-3" style="background:#393185;border-color:#393185;display:inline-flex;align-items:center;gap:.35rem;white-space:normal;">
                            <i class="bi bi-arrow-right-circle"></i> Take Action — Suspend this Account
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="text-center text-secondary py-5"><i class="bi bi-bell-slash fs-1 d-block mb-2"></i>You don't have any notifications yet.</div>
    @endforelse
    <div class="mt-3">{{ $notifications->links() }}</div>
</div>
@endsection
