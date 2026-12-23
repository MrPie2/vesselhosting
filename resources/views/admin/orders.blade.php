@extends('layouts.dashboard')
@section('content')
<h2 class="fw-bold mb-4">Orders</h2>
@if($errors->any())
<div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
<div class="table-card table-responsive"><table class="table align-middle mb-0">
<thead><tr><th class="px-4">Order</th><th>Customer</th><th>Status</th><th>Total</th><th>Date</th><th>Action</th></tr></thead>
<tbody>@forelse($orders as $order)
<tr>
<td class="px-4 fw-semibold">{{ $order->number }}</td>
<td>{{ $order->user?->email }}</td>
<td>
<div>{{ ucfirst(str_replace('_',' ',$order->status)) }}</div>
<div class="small text-secondary">Provisioning: {{ ucfirst(str_replace('_',' ',$order->provisioning_status ?: 'not started')) }}</div>
@if($order->provisioning_error)<div class="small text-danger mt-1" style="max-width:320px;white-space:normal">{{ $order->provisioning_error }}</div>@endif
</td>
<td>{{ $order->currency }} {{ number_format($order->total,2) }}</td>
<td>{{ $order->created_at->format('M d, Y') }}</td>
<td>
@if(in_array($order->status, ['pending', 'payment_failed'], true))
<button class="btn btn-sm btn-outline-success" type="button" data-bs-toggle="collapse" data-bs-target="#offline-payment-{{ $order->getKey() }}">Mark paid offline</button>
@elseif($order->status === 'paid' && $order->provisioning_status === 'failed')
<form method="POST" action="{{ route('admin.orders.retry-provisioning', $order) }}" onsubmit="return confirm('Retry the failed domain registration and/or WHM hosting steps for this paid order?')">
@csrf
<button class="btn btn-sm btn-outline-warning" type="submit">Retry failed steps</button>
</form>
@else
<span class="small text-secondary">—</span>
@endif
</td>
</tr>
@if(in_array($order->status, ['pending', 'payment_failed'], true))
<tr class="collapse" id="offline-payment-{{ $order->getKey() }}">
<td colspan="6" class="px-4 py-3 bg-light">
<form method="POST" action="{{ route('admin.orders.mark-paid-offline', $order) }}" class="row g-2 align-items-end">
@csrf
<div class="col-md-2"><label class="form-label small">Amount ({{ $order->currency }})</label><input class="form-control form-control-sm" type="number" name="amount" min="0.01" step="0.01" value="{{ number_format($order->total, 2, '.', '') }}" required></div>
<div class="col-md-2"><label class="form-label small">Method</label><select class="form-select form-select-sm" name="method" required><option value="bank_transfer">Bank transfer</option><option value="cash">Cash</option><option value="pos">POS</option><option value="other">Other</option></select></div>
<div class="col-md-2"><label class="form-label small">Reference</label><input class="form-control form-control-sm" name="reference" maxlength="255" placeholder="Transaction ref"></div>
<div class="col-md-2"><label class="form-label small">Date received</label><input class="form-control form-control-sm" type="datetime-local" name="received_at" value="{{ now()->format('Y-m-d\\TH:i') }}" required></div>
<div class="col-md-3"><label class="form-label small">Admin note</label><input class="form-control form-control-sm" name="note" maxlength="2000" placeholder="Optional note"></div>
<div class="col-md-1"><button class="btn btn-sm btn-success w-100" type="submit" onclick="return confirm('Confirm that the full offline payment has been received and queue provisioning?')">Confirm</button></div>
</form>
</td>
</tr>
@endif
@empty<tr><td colspan="6" class="p-5 text-center text-secondary">No orders yet.</td></tr>@endforelse</tbody></table></div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
