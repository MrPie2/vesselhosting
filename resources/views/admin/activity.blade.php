@extends('layouts.dashboard')
@section('content')
<div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
    <div><h2 class="fw-bold mb-1">Activity log</h2><p class="text-secondary mb-0">A live record of important events and operations across Vesselhost.</p></div>
    <span class="badge rounded-pill text-bg-light">{{ number_format($activities->total()) }} recorded events</span>
</div>

<div class="table-card p-3 p-md-4 mb-4">
    <form method="GET" action="{{ route('admin.activity') }}" class="row g-2 align-items-end">
        <div class="col-12 col-md-5"><label class="form-label small fw-semibold">Search activity</label><input class="form-control" name="search" value="{{ $search }}" placeholder="Search description, event, admin or customer"></div>
        <div class="col-6 col-md-3"><label class="form-label small fw-semibold">Category</label><select class="form-select" name="category"><option value="">All categories</option>@foreach($categories as $item)<option value="{{ $item }}" @selected($category === $item)>{{ ucfirst($item) }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label small fw-semibold">Status</label><select class="form-select" name="status"><option value="">All statuses</option>@foreach(['success','warning','failed','info'] as $item)<option value="{{ $item }}" @selected($status === $item)>{{ ucfirst($item) }}</option>@endforeach</select></div>
        <div class="col-12 col-md-2 d-flex gap-2"><button class="btn btn-vh flex-grow-1">Filter</button><a href="{{ route('admin.activity') }}" class="btn btn-light">Reset</a></div>
    </form>
</div>

<div class="table-card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="fw-bold mb-0">Platform activity</h5><span class="small text-secondary">Newest first</span></div>
    <div class="activity-stream">
        @forelse($activities as $activity)
            <div class="d-flex gap-3 py-3 border-bottom">
                <div class="flex-shrink-0 rounded-circle d-grid place-items-center
                    {{ $activity->status === 'failed' ? 'bg-danger-subtle text-danger' : ($activity->status === 'success' ? 'bg-success-subtle text-success' : ($activity->status === 'warning' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-light text-secondary')) }}"
                    style="width:40px;height:40px"><i class="bi {{ $activity->status === 'failed' ? 'bi-exclamation-triangle' : ($activity->status === 'success' ? 'bi-check2-circle' : ($activity->status === 'warning' ? 'bi-exclamation-circle' : 'bi-activity')) }}"></i></div>
                <div class="min-w-0 flex-grow-1">
                    <div class="d-flex flex-wrap align-items-center gap-2"><strong>{{ $activity->description }}</strong><span class="badge rounded-pill text-bg-light">{{ ucfirst($activity->category) }}</span><span class="badge rounded-pill {{ $activity->status === 'failed' ? 'text-bg-danger' : ($activity->status === 'success' ? 'text-bg-success' : ($activity->status === 'warning' ? 'text-bg-warning' : 'text-bg-secondary')) }}">{{ ucfirst($activity->status) }}</span></div>
                    <div class="small text-secondary mt-1">
                        {{ $activity->user?->name ?? 'System' }}
                        @if($activity->user?->email) · {{ $activity->user->email }} @endif
                        · {{ $activity->created_at->format('M d, Y · h:i:s A') }}
                        ({{ $activity->created_at->diffForHumans() }})
                    </div>
                    @if($activity->properties)
                        <details class="mt-2"><summary class="small text-vh" style="cursor:pointer">View event details</summary><div class="small bg-light rounded-3 p-2 mt-2"><pre class="mb-0 text-wrap">{{ json_encode($activity->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></div></details>
                    @endif
                </div>
            </div>
        @empty
            <div class="text-center py-5"><i class="bi bi-activity fs-1 text-secondary"></i><h6 class="fw-bold mt-3">No activity recorded yet</h6><p class="small text-secondary mb-0">Events will appear here as platform activity is logged.</p></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $activities->links() }}</div>
</div>
@endsection
