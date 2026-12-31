@extends('layouts.dashboard')
@section('content')
<div class="mb-4"><h2 class="fw-bold">Admin overview</h2><p class="text-secondary">Vessel Host operations center.</p></div>
<div class="row g-4 align-items-start">
<div class="col-12 col-md-8">
<div class="row g-3 mb-4">
@foreach([['Customers',$customers,'bi-people'],['Domains',$domains,'bi-globe2'],['Hosting',$hosting,'bi-server'],['Recent orders',$orders->count(),'bi-receipt']] as $stat)
<div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon"><i class="bi {{ $stat[2] }}"></i></div><div class="small text-secondary mt-3">{{ $stat[0] }}</div><div class="h3 fw-bold">{{ $stat[1] }}</div></div></div>
@endforeach
</div>

<div class="row g-4 mb-4">
<div class="col-12 col-md-6"><div class="table-card p-3 p-md-4"><h5 class="fw-bold mb-1">Orders</h5><p class="small text-secondary mb-3">Orders created each month · last 12 months</p><div style="height:250px;position:relative"><canvas id="monthlyOrdersChart" aria-label="Monthly order count chart" role="img"></canvas></div></div></div>
<div class="col-12 col-md-6"><div class="table-card p-3 p-md-4"><h5 class="fw-bold mb-1">Invoices</h5><p class="small text-secondary mb-3">Invoice value by currency · last 12 months</p><div style="height:250px;position:relative"><canvas id="monthlyInvoicesChart" aria-label="Monthly invoice value chart by currency" role="img"></canvas></div><div class="small text-secondary mt-2">Invoice values are calculated from existing order totals. Different currencies are displayed as separate series.</div></div></div>
</div>
<div class="table-card p-3 p-md-4"><div class="d-flex justify-content-between mb-3"><h5 class="fw-bold mb-0">Recent orders</h5><a class="text-vh" href="{{ route('admin.orders') }}">View all orders</a></div><div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Status</th><th>Total</th><th>Date</th></tr></thead><tbody>@forelse($orders as $order)<tr><td>{{ $order->number }}</td><td>{{ $order->status }}</td><td>{{ $order->currency }} {{ number_format($order->total,2) }}</td><td>{{ $order->created_at->format('M d') }}</td></tr>@empty<tr><td colspan="4" class="text-center text-secondary py-4">No orders yet.</td></tr>@endforelse</tbody></table></div></div>
</div>
<div class="col-12 col-md-4"><div class="table-card p-3 p-md-4"><div class="d-flex justify-content-between align-items-center mb-3"><div><h5 class="fw-bold mb-1">Activity log</h5><p class="small text-secondary mb-0">Latest 20 platform events</p></div><a class="small text-vh fw-semibold text-decoration-none" href="{{ route('admin.activity') }}">See all <i class="bi bi-arrow-right"></i></a></div>
<div class="activity-log-scroll">
@forelse($activities as $activity)
<div class="d-flex gap-2 py-3 border-bottom"><div class="activity-log-icon flex-shrink-0 rounded-circle {{ $activity->status === 'failed' ? 'bg-danger-subtle text-danger' : ($activity->status === 'success' ? 'bg-success-subtle text-success' : ($activity->status === 'warning' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-light text-secondary')) }}" style="width:34px;height:34px"><i class="bi {{ $activity->status === 'failed' ? 'bi-exclamation-triangle' : ($activity->status === 'success' ? 'bi-check2-circle' : ($activity->status === 'warning' ? 'bi-exclamation-circle' : 'bi-activity')) }}"></i></div><div class="min-w-0 flex-grow-1"><div class="small fw-semibold">{{ $activity->description }}</div><div class="d-flex flex-wrap gap-1 mt-1"><span class="badge rounded-pill text-bg-light">{{ ucfirst($activity->category) }}</span><span class="badge rounded-pill {{ $activity->status === 'failed' ? 'text-bg-danger' : ($activity->status === 'success' ? 'text-bg-success' : ($activity->status === 'warning' ? 'text-bg-warning' : 'text-bg-secondary')) }}">{{ ucfirst($activity->status) }}</span></div><div class="small text-secondary mt-1">{{ $activity->user?->name ?? 'System' }} · {{ $activity->created_at->diffForHumans() }}</div>@if($activity->properties)<details class="mt-1"><summary class="small text-vh" style="cursor:pointer">Details</summary><pre class="small bg-light rounded-2 p-2 mt-1 text-wrap mb-0">{{ json_encode($activity->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></details>@endif</div></div>
@empty<div class="text-center py-5"><i class="bi bi-activity fs-2 text-secondary"></i><p class="small text-secondary mt-2 mb-0">No activity recorded yet.</p></div>@endforelse
</div>
</div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded',function(){
const labels=@json($performanceMonthLabels),orderValues=@json($monthlyOrderCounts),invoiceSeries=@json($monthlyInvoiceSeries);
const commonOptions={responsive:true,maintainAspectRatio:false,interaction:{intersect:false,mode:'index'},plugins:{legend:{display:true,position:'bottom',labels:{usePointStyle:true,boxWidth:7,padding:18}}},scales:{x:{grid:{display:false},ticks:{maxRotation:0,autoSkip:true}},y:{beginAtZero:true,grid:{color:'rgba(120, 130, 150, .12)'},ticks:{precision:0}}}};
const ordersCanvas=document.getElementById('monthlyOrdersChart');
if(ordersCanvas)new Chart(ordersCanvas,{type:'line',data:{labels,datasets:[{label:'Orders',data:orderValues,borderColor:'#5b4bca',backgroundColor:'rgba(91,75,202,.12)',fill:true,tension:.35,borderWidth:3,pointRadius:3,pointHoverRadius:5}]},options:{...commonOptions,plugins:{...commonOptions.plugins,legend:{display:false}}}});
const invoiceCanvas=document.getElementById('monthlyInvoicesChart');
if(invoiceCanvas){const palette=['#5b4bca','#16a085','#e09b36','#d45d79','#3986c8'];const datasets=invoiceSeries.map((series,index)=>({label:series.label,data:series.data,borderColor:palette[index%palette.length],backgroundColor:palette[index%palette.length],tension:.35,borderWidth:3,pointRadius:3,pointHoverRadius:5,fill:false}));new Chart(invoiceCanvas,{type:'line',data:{labels,datasets},options:{...commonOptions,scales:{...commonOptions.scales,y:{...commonOptions.scales.y,ticks:{callback:value=>Number(value).toLocaleString()}}}}});}
});
</script>
@endsection
