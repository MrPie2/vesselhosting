@extends('layouts.dashboard')
@section('content')
<div class="mb-4">
    <h2 class="fw-bold mb-1">Notifications & broadcasts</h2>
    <p class="text-secondary mb-0">Send service updates and announcements to your customers.</p>
</div>
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-4">
    <div class="col-xl-7">
        <div class="table-card p-3 p-lg-4">
            <h5 class="fw-bold mb-1">Compose announcement</h5>
            <p class="small text-secondary mb-4">Choose who receives it and whether it appears in the dashboard, arrives by email, or both.</p>
            <form method="POST" action="{{ route('admin.broadcasts.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">Announcement title</label>
                    <input name="title" class="form-control" maxlength="180" value="{{ old('title') }}" placeholder="e.g. Scheduled maintenance" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Message</label>
                    <textarea name="message" class="form-control" rows="5" maxlength="5000" placeholder="Write your announcement..." required>{{ old('message') }}</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Optional dashboard link</label>
                    <input name="url" class="form-control" maxlength="500" value="{{ old('url') }}" placeholder="/dashboard/hosting">
                    <div class="form-text">Use a path within Vesselhost beginning with /.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Audience</label>
                    <select name="audience" id="broadcast-audience" class="form-select">
                        <option value="all" @selected(old('audience', 'all') === 'all')>All customers</option>
                        <option value="selected" @selected(old('audience') === 'selected')>Selected customers</option>
                    </select>
                </div>
                <div class="mb-3" id="customer-picker" hidden>
                    <label class="form-label fw-semibold">Select customers</label>
                    <div class="border rounded-3 p-3" style="max-height:240px;overflow:auto">
                        @forelse($customers as $customer)
                            <label class="d-flex align-items-center gap-2 py-2 border-bottom">
                                <input type="checkbox" name="customer_ids[]" value="{{ $customer->id }}" @checked(in_array((string) $customer->id, old('customer_ids', [])))>
                                <span><span class="d-block fw-semibold">{{ $customer->name }}</span><span class="small text-secondary">{{ $customer->email }}</span></span>
                            </label>
                        @empty
                            <div class="small text-secondary">No customers are registered yet.</div>
                        @endforelse
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Delivery method</label>
                    <select name="delivery" class="form-select">
                        <option value="in_app" @selected(old('delivery', 'both') === 'in_app')>In-app notification only</option>
                        <option value="email" @selected(old('delivery') === 'email')>Email only</option>
                        <option value="both" @selected(old('delivery', 'both') === 'both')>In-app notification + email</option>
                    </select>
                </div>
                <button class="btn btn-vh"><i class="bi bi-megaphone me-1"></i> Send broadcast</button>
            </form>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="table-card p-3 p-lg-4">
            <h6 class="fw-bold">Before you send</h6>
            <ul class="small text-secondary ps-3 mb-0">
                <li class="mb-2">All customers includes every account with the customer role.</li>
                <li class="mb-2">Selected customers lets you target specific accounts.</li>
                <li class="mb-2">In-app notifications appear in the dashboard notification centre.</li>
                <li class="mb-2">Email delivery uses the SMTP/mail settings configured for Vesselhost.</li>
                <li>Email-only broadcasts are not stored in the in-app notification centre.</li>
            </ul>
            <div class="border-top mt-3 pt-3 small text-secondary"><strong>{{ $customers->count() }}</strong> customer accounts currently available for broadcasts.</div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const audience = document.getElementById('broadcast-audience');
    const picker = document.getElementById('customer-picker');
    function syncPicker() {
        picker.hidden = audience.value !== 'selected';
        picker.querySelectorAll('input[type="checkbox"]').forEach(input => input.required = audience.value === 'selected');
    }
    audience.addEventListener('change', syncPicker);
    syncPicker();
});
</script>
@endpush
