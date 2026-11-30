@extends('layouts.app')
@section('title', __('Alerts'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div><h1 class="page-title">{{ __('Alerts') }}</h1><p class="page-sub mb-0">{{ __('Calculated now from recorded stock. Expiry flag: :days days before expiry. Low stock counts non-expired stock only.', ['days' => $days]) }}</p></div>
  <form method="GET">@include('partials.station-filter')</form>
</div>
<div class="card mb-3"><div class="card-header d-flex justify-content-between"><span><i class="bi bi-exclamation-triangle text-warning"></i> {{ __('Low-stock alerts') }}</span><span class="badge text-bg-warning">{{ $low->count() }}</span></div>
  <div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ __('Facility') }}</th><th>{{ __('Item') }}</th><th class="text-end">{{ __('Usable qty') }}</th><th class="text-end">{{ __('Threshold') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead><tbody>
  @forelse($low as $a)<tr><td>{{ $a->station->name }} <span class="badge text-bg-light border">{{ $a->station->facilityLabel() }}</span></td><td>{{ $a->item->label() }}</td><td class="text-end">{{ $a->quantity }} {{ $a->item->unit }}</td><td class="text-end">{{ $a->threshold }}</td>
    <td>@if($a->is_stockout)<span class="badge text-bg-danger">{{ __('Stockout') }}</span>@else<span class="badge text-bg-warning">{{ __('Low stock') }}</span>@endif</td>
    <td class="text-end">@if(auth()->user()->isAdmin() || (int) auth()->user()->bhs_station_id === (int) $a->station->id)<a class="btn btn-outline-primary" href="{{ route('transactions.create', ['type' => 'receipt', 'item' => $a->item->id]) }}">{{ __('Receive stock') }}</a>@endif</td></tr>
  @empty<tr><td colspan="6" class="text-center text-muted py-4"><i class="bi bi-check-circle text-success"></i> {{ __('No open low-stock alerts.') }}</td></tr>@endforelse</tbody></table></div></div>
<div class="card"><div class="card-header d-flex justify-content-between"><span><i class="bi bi-hourglass-split text-danger"></i> {{ __('Approaching-expiry and expired batches') }}</span><span class="badge text-bg-danger">{{ $near->count() }}</span></div>
  <div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ __('Facility') }}</th><th>{{ __('Item') }}</th><th>{{ __('Batch') }}</th><th class="text-end">{{ __('Qty') }}</th><th>{{ __('Expiry') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead><tbody>
  @forelse($near as $b)<tr><td>{{ $b->station->name }} <span class="badge text-bg-light border">{{ $b->station->facilityLabel() }}</span></td><td>{{ $b->item->label() }}</td><td>{{ $b->batch_number ?: '—' }}</td><td class="text-end">{{ $b->quantity_remaining }}</td><td class="text-nowrap">{{ $b->expiry_date->format('M d, Y') }}</td>
    <td>@if($b->is_expired)<span class="badge text-bg-danger">{{ __('Expired :days d ago', ['days' => abs($b->days_left)]) }}</span>@else<span class="badge text-bg-warning">{{ __(':days day(s) left', ['days' => $b->days_left]) }}</span>@endif</td>
    <td class="text-end">@if(auth()->user()->isAdmin() || (int) auth()->user()->bhs_station_id === (int) $b->station->id)<a class="btn btn-outline-secondary" href="{{ route('transactions.create', ['type' => 'adjustment', 'item' => $b->item_id]) }}">{{ __('Remove stock') }}</a>@endif</td></tr>
  @empty<tr><td colspan="7" class="text-center text-muted py-4"><i class="bi bi-check-circle text-success"></i> {{ __('No open expiry alerts.') }}</td></tr>@endforelse</tbody></table></div>
  <div class="card-footer bg-white small text-muted">{{ __('Disposal approval stays with the midwife; record the removal as an adjustment with the approver\'s name.') }}</div></div>
@endsection
