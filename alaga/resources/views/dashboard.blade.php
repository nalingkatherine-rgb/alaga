@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div><h1 class="page-title">{{ __('Dashboard') }}</h1><p class="page-sub mb-0">@if($sid){{ __('Stock and equipment recorded for') }} {{ optional($stations->firstWhere('id', $sid))->name }}@elseif(auth()->user()->canViewAllFacilities()){{ __('Stock and equipment recorded across your permitted facilities') }}@else{{ __('Stock and equipment recorded at your BHS') }}@endif. {{ __('Figures reflect recorded data only.') }}</p></div>
  <form method="GET">@include('partials.station-filter')</form>
</div>

<div class="card mb-3"><div class="card-header">{{ __('Common tasks') }}</div><div class="card-body">
  <p class="small text-muted">{{ __('Choose the action that matches what happened: receive new supplies, issue supplies that are given out, or record expired/damaged stock in an adjustment.') }}</p>
  <div class="row g-2">
    <div class="col-12 col-sm-6"><a class="btn btn-primary w-100" href="{{ route('transactions.create', ['type' => 'receipt']) }}"><i class="bi bi-box-arrow-in-down"></i> {{ __('Receive stock (add supplies)') }}</a></div>
    <div class="col-12 col-sm-6"><a class="btn btn-outline-primary w-100" href="{{ route('transactions.create', ['type' => 'issue']) }}"><i class="bi bi-box-arrow-up"></i> {{ __('Issue stock (give out supplies)') }}</a></div>
    <div class="col-12 col-sm-6"><a class="btn btn-outline-primary w-100" href="{{ route('assets.create') }}"><i class="bi bi-qr-code"></i> {{ __('Register equipment') }}</a></div>
    <div class="col-12 col-sm-6"><a class="btn btn-outline-primary w-100" href="{{ route('alerts.index') }}"><i class="bi bi-bell"></i> {{ __('Check stock alerts') }}</a></div>
  </div>
</div></div>

<div class="row g-3 mb-3">
  @php $c = $cards; $tiles = [
    [__('Total Items'), $c['items'], 'bi-capsule', 'ico-teal', route('items.index')],
    [__('Total Stock'), number_format($c['stock']), 'bi-boxes', 'ico-blue', route('items.index')],
    [__('Low stock'), $c['low'], 'bi-exclamation-triangle', 'ico-amber', route('alerts.index', ['station' => $sid])],
    [__('Near Expiry'), $c['near'], 'bi-hourglass-split', 'ico-red', route('alerts.index', ['station' => $sid])],
    [__('Total Assets'), $c['assets'], 'bi-tools', 'ico-violet', route('assets.index', ['station' => $sid])],
    [__('Transactions'), number_format($c['tx']), 'bi-arrow-left-right', 'ico-green', route('transactions.index', ['station' => $sid])],
  ]; @endphp
  @foreach($tiles as [$label, $val, $icon, $cls, $url])
  <div class="col-6 col-md-4 col-xl-2"><a href="{{ $url }}" class="text-decoration-none text-reset"><div class="card h-100"><div class="stat">
    <div class="ico {{ $cls }}"><i class="bi {{ $icon }}"></i></div><div><div class="num">{{ $val }}</div><div class="lbl">{{ $label }}</div></div>
  </div></div></a></div>
  @endforeach
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8"><div class="card h-100"><div class="card-header">{{ __('Monthly Stock Movement') }} <span class="text-muted fw-normal small">({{ __('units, last 6 months') }})</span></div>
    <div class="card-body"><div style="position:relative;height:280px"><canvas id="movChart"></canvas></div></div></div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-header">{{ __('Inventory by Category') }}</div>
    <div class="card-body">@if($byCat->isEmpty())<p class="text-muted mb-0">{{ __('No stock recorded yet.') }}</p>@else<div style="position:relative;height:280px"><canvas id="catChart"></canvas></div>@endif</div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-5"><div class="card h-100"><div class="card-header">{{ __('Expiry Monitoring') }} <span class="text-muted fw-normal small">({{ __('batches with stock') }})</span></div>
    <ul class="list-group list-group-flush">
      @foreach($expiry as $label => $n)
      <li class="list-group-item d-flex justify-content-between align-items-center">{{ match($loop->index) { 0 => __('Expired'), 1 => __('Within :days days', ['days' => 30]), 2 => __('Within :range days', ['range' => '31–' . $days]), default => __('Beyond :days days / no expiry', ['days' => $days]) } }}
        <span class="badge rounded-pill {{ $loop->index === 0 ? 'text-bg-danger' : ($loop->index === 1 ? 'text-bg-warning' : ($loop->index === 2 ? 'text-bg-info' : 'text-bg-success')) }}">{{ $n }}</span></li>
      @endforeach
    </ul></div></div>
  <div class="col-lg-7"><div class="card h-100"><div class="card-header">{{ __('Expiry reminder') }}</div><div class="card-body d-flex align-items-center">
    <p class="text-muted mb-0">{{ __('Batches are flagged :days days before expiry. Check stock alerts regularly; they are recalculated each time this page opens.', ['days' => $days]) }}</p>
  </div></div></div>
</div>

@if($stationRows)
<div class="card mb-3"><div class="card-header">{{ __('Facility Overview') }}</div>
  <div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>{{ __('Facility') }}</th><th class="text-end">{{ __('Stock on hand') }}</th><th class="text-end">{{ __('Low stock') }}</th><th class="text-end">{{ __('Near Expiry') }}</th><th class="text-end">{{ __('Assets') }}</th></tr></thead>
    <tbody>@foreach($stationRows as $r)<tr><td><a href="{{ route('dashboard', ['station' => $r->station->id]) }}">{{ $r->station->name }}</a> <span class="badge text-bg-light border">{{ $r->station->facilityLabel() }}</span></td>
      <td class="text-end">{{ number_format($r->stock) }}</td><td class="text-end">@if($r->low)<span class="badge text-bg-warning">{{ $r->low }}</span>@else 0 @endif</td>
      <td class="text-end">@if($r->near)<span class="badge text-bg-danger">{{ $r->near }}</span>@else 0 @endif</td><td class="text-end">{{ $r->assets }}</td></tr>@endforeach</tbody>
  </table></div></div>
@endif

<div class="card"><div class="card-header">{{ __('Recent Transactions') }}</div>
  <div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Facility') }}</th><th>{{ __('Type') }}</th><th>{{ __('Item') }}</th><th class="text-end">{{ __('Qty') }}</th><th>{{ __('By') }}</th></tr></thead>
    <tbody>@forelse($recent as $t)<tr><td>{{ $t->transaction_date->format('M d, Y') }}</td><td>{{ $t->station->name }}</td>
      <td>@include('partials.txtype', ['t' => $t->transaction_type])</td><td>{{ $t->item->label() }}</td><td class="text-end">{{ $t->quantity }}</td><td>{{ $t->user->name }}</td></tr>
      @empty<tr><td colspan="6" class="text-center text-muted py-4">No transactions yet.</td></tr>@endforelse</tbody>
  </table></div></div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/js/chart.umd.js') }}"></script>
<script>
(function(){
  var mov = @json($movement), cat = @json($byCat);
  new Chart(document.getElementById('movChart'), {type:'bar', data:{labels:mov.labels, datasets:[
    {label:@json(__('Received')), data:mov.receipts, backgroundColor:'#0d7377', borderRadius:4},
    {label:@json(__('Issued / adjusted')), data:mov.issues, backgroundColor:'#f59e0b', borderRadius:4}]},
    options:{responsive:true, maintainAspectRatio:false, plugins:{legend:{position:'bottom'}}, scales:{y:{beginAtZero:true, ticks:{precision:0}}}}});
  var el = document.getElementById('catChart');
  if (el) new Chart(el, {type:'doughnut', data:{labels:Object.keys(cat), datasets:[{data:Object.values(cat),
    backgroundColor:['#0d7377','#2563eb','#f59e0b','#7c3aed','#16a34a','#dc2626','#0891b2','#a16207']}]},
    options:{responsive:true, maintainAspectRatio:false, plugins:{legend:{position:'bottom'}}}});
})();
</script>
@endpush
