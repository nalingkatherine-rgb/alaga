@extends('layouts.app')
@section('title', __('Inventory'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div><h1 class="page-title">{{ __('Inventory') }}</h1><p class="page-sub mb-0">{{ __('Quantity on hand by item and batch. Batches are listed earliest expiry first (FEFO).') }}</p></div>
  <div class="d-flex gap-2">
    <a href="{{ route('transactions.create', ['type' => 'receipt']) }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-in-down"></i> {{ __('Receive') }}</a>
    <a href="{{ route('transactions.create', ['type' => 'issue']) }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-up"></i> {{ __('Issue') }}</a>
    @if(auth()->user()->isAdmin())<a href="{{ route('items.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('Add item') }}</a>@endif
  </div>
</div>
<div class="card mb-3"><div class="card-body py-2">
  <form method="GET" class="row g-2 align-items-center">
    <div class="col-12 col-md"><input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="{{ __('Search name, brand or item code') }}" aria-label="{{ __('Search') }}"></div>
    <div class="col-6 col-md-auto"><select name="category" class="form-select form-select-sm" aria-label="{{ __('Category') }}"><option value="">{{ __('All categories') }}</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected((string)$cat === (string)$c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-6 col-md-auto">@include('partials.station-filter')</div>
    @if(auth()->user()->isAdmin())<div class="col-auto"><div class="form-check"><input class="form-check-input" type="checkbox" name="archived" value="1" id="arch" @checked($showArchived) onchange="this.form.submit()"><label class="form-check-label small" for="arch">{{ __('Show archived') }}</label></div></div>@endif
    <div class="col-auto"><button class="btn btn-sm btn-primary">{{ __('Search') }}</button></div>
  </form>
</div></div>
<div class="card"><div class="table-responsive"><table class="table mb-0">
  <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Item') }}</th><th>{{ __('Category') }}</th><th class="text-end">{{ __('On hand') }}</th><th class="text-end">{{ __('Low-stock at') }}</th><th style="min-width:230px">{{ __('Batches (earliest expiry first)') }}</th>@if(auth()->user()->isAdmin())<th></th>@endif</tr></thead>
  <tbody>
  @forelse($items as $it)
    @php $bs = $batches->get($it->id, collect()); $qty = $bs->sum('quantity_remaining'); $low = $it->is_active && $qty <= $it->low_stock_threshold && ($it->low_stock_threshold > 0 || $qty == 0); @endphp
    <tr class="{{ $it->is_active ? '' : 'table-secondary' }}">
      <td class="text-nowrap small text-muted">{{ $it->item_code }}</td>
      <td><strong>{{ $it->name }}</strong>@if($it->brand)<div class="small text-muted">{{ $it->brand }}</div>@endif @unless($it->is_active)<span class="badge text-bg-secondary">{{ __('Archived') }}</span>@endunless</td>
      <td>{{ $it->category->name ?? '—' }}</td>
      <td class="text-end fw-semibold">{{ number_format($qty) }} <span class="small text-muted fw-normal">{{ $it->unit }}</span> @if($low)<i class="bi bi-exclamation-triangle-fill text-warning" title="{{ __('At or below the low-stock threshold') }}"></i>@endif</td>
      <td class="text-end">{{ $it->low_stock_threshold }}</td>
      <td>@forelse($bs as $b)@php $cls = $b->isExpired() ? 'bad' : ($b->expiry_date && $b->expiry_date->lte(today()->addDays(30)) ? 'warn' : ''); @endphp
        <span class="batch-chip {{ $cls }}" title="{{ $b->station->name }}">{{ $b->batch_number ?: __('no lot') }} · {{ $b->quantity_remaining }} · {{ $b->expiry_date ? $b->expiry_date->format('M d, Y') : __('no expiry') }}@if(! $sid) · {{ $b->station->name }}@endif</span>
        @empty<span class="text-muted small">{{ __('No stock') }}</span>@endforelse</td>
      @if(auth()->user()->isAdmin())<td class="text-nowrap text-end"><div class="btn-group">
        <a href="{{ route('items.edit', $it) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
        <form method="POST" action="{{ route('items.destroy', $it) }}" class="d-inline-block" onsubmit="return confirm(@js($it->is_active ? __('Archive this item?') : __('Restore this item?')))">@csrf @method('DELETE')
          <button class="btn btn-sm btn-outline-secondary" title="{{ $it->is_active ? __('Archive') : __('Restore') }}"><i class="bi {{ $it->is_active ? 'bi-archive' : 'bi-arrow-counterclockwise' }}"></i></button></form></div></td>@endif
    </tr>
  @empty<tr><td colspan="7" class="text-center text-muted py-4">{{ __('No items found.') }}</td></tr>@endforelse
  </tbody></table></div>
  @if($items->hasPages())<div class="card-footer bg-white">{{ $items->links() }}</div>@endif
</div>
@endsection
