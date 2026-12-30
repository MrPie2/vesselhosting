@extends('layouts.dashboard')
@section('content')
<div class="mb-4"><h2 class="fw-bold">Admin overview</h2>
<p class="text-secondary">Vessel Host operations center.</p></div>
<div class="row g-3 mb-4">
@foreach([['Customers',$customers,'bi-people'],['Domains',$domains,'bi-globe2'],['Hosting',$hosting,'bi-server'],['Recent orders',$orders->count(),'bi-receipt']] as $stat)
<div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon"><i class="bi {{ $stat[2] }}"></i></div>
<div class="small text-secondary mt-3">{{ $stat[0] }}</div>
<div class="h3 fw-bold">{{ $stat[1] }}</div></div></div>
@endforeach
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-xl-6">
        <div class="table-card p-3 p-md-4 h-100">
            <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                <div><h5 class="fw-bold mb-1">Orders</h5><p class="small text-secondary mb-0">Orders created each month · last 12 months</p></div>
                <span class="badge rounded-pill text-bg-light">Volume</span>
            </div>
            <div style="height:280px;position:relative"><canvas id="monthlyOrdersChart" aria-label="Monthly order count chart" role="img"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-xl-6">
        <div class="table-card p-3 p-md-4 h-100">
            <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                <div><h5 class="fw-bold mb-1">Invoices</h5><p class="small text-secondary mb-0">Invoice value by currency · last 12 months</p></div>
                <span class="badge rounded-pill text-bg-light">Value</span>
            </div>
            <div style="height:280px;position:relative"><canvas id="monthlyInvoicesChart" aria-label="Monthly invoice value chart by currency" role="img"></canvas></div>
            <div class="small text-secondary mt-2">Invoice values are calculated from existing order totals. Different currencies are displayed as separate series.</div>
        </div>
    </div>
</div>

<div class="table-card p-4"><div class="d-flex justify-content-between mb-3">
    <h5 class="fw-bold">Recent orders</h5><a class="text-vh" href="{{ route('admin.orders') }}">View all orders</a></div>
<div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Status</th><th>Total</th><th>Date</th></tr></thead><tbody>@forelse($orders as $order)<tr><td>{{ $order->number }}</td><td>{{ $order->status }}</td><td>{{ $order->currency }} {{ number_format($order->total,2) }}</td><td>{{ $order->created_at->format('M d') }}</td></tr>@empty<tr><td colspan="4" class="text-center text-secondary py-4">No orders yet.</td></tr>@endforelse</tbody></table></div></div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const labels = @json($performanceMonthLabels);
    const orderValues = @json($monthlyOrderCounts);
    const invoiceSeries = @json($monthlyInvoiceSeries);

    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { intersect: false, mode: 'index' },
        plugins: {
            legend: { display: true, position: 'bottom', labels: { usePointStyle: true, boxWidth: 7, padding: 18 } }
        },
        scales: {
            x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } },
            y: { beginAtZero: true, grid: { color: 'rgba(120, 130, 150, .12)' }, ticks: { precision: 0 } }
        }
    };

    const ordersCanvas = document.getElementById('monthlyOrdersChart');
    if (ordersCanvas) {
        new Chart(ordersCanvas, {
            type: 'line',
            data: { labels, datasets: [{ label: 'Orders', data: orderValues, borderColor: '#5b4bca', backgroundColor: 'rgba(91,75,202,.12)', fill: true, tension: .35, borderWidth: 3, pointRadius: 3, pointHoverRadius: 5 }] },
            options: { ...commonOptions, plugins: { ...commonOptions.plugins, legend: { display: false } } }
        });
    }

    const invoiceCanvas = document.getElementById('monthlyInvoicesChart');
    if (invoiceCanvas) {
        const palette = ['#5b4bca', '#16a085', '#e09b36', '#d45d79', '#3986c8'];
        const datasets = invoiceSeries.map((series, index) => ({
            label: series.label,
            data: series.data,
            borderColor: palette[index % palette.length],
            backgroundColor: palette[index % palette.length],
            tension: .35,
            borderWidth: 3,
            pointRadius: 3,
            pointHoverRadius: 5,
            fill: false
        }));
        new Chart(invoiceCanvas, {
            type: 'line',
            data: { labels, datasets },
            options: { ...commonOptions, scales: { ...commonOptions.scales, y: { ...commonOptions.scales.y, ticks: { callback: value => Number(value).toLocaleString() } } } }
        });
    }
});
</script>
@endsection
