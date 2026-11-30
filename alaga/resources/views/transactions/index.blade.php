@extends('layouts.app')
@section('title', __('Stock Transactions'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div><h1 class="page-title">{{ __('Stock Transactions') }}</h1><p class="page-sub mb-0">{{ __('Receipts, issues and adjustments. Each row shows who recorded it and when it was encoded.') }}</p></div>
  <a href="{{ route('transactions.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('New transaction') }}</a>
</div>
<div class="card mb-3"><div class="card-body py-2"><form method="GET" class="row g-2 align-items-center">
  <div class="col-6 col-md-auto"><select name="type" class="form-select form-select-sm" aria-label="{{ __('Type') }}"><option value="">{{ __('All types') }}</option>@foreach(['receipt'=>'Receipt','issue'=>'Issue','adjustment'=>'Adjustment'] as $k=>$v)<option value="{{ $k }}" @selected(request('type')===$k)>{{ __($v) }}</option>@endforeach</select></div>
  <div class="col-6 col-md-auto"><input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm" aria-label="{{ __('From') }}"></div>
  <div class="col-6 col-md-auto"><input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm" aria-label="{{ __('To') }}"></div>
  <div class="col-6 col-md-auto">@include('partials.station-filter')</div>
  <div class="col-auto"><button class="btn btn-sm btn-primary">{{ __('Filter') }}</button> <a href="{{ route('transactions.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset') }}</a></div>
</form></div></div>
<div class="card"><div class="table-responsive"><table class="table mb-0">
  <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Facility') }}</th><th>{{ __('Type') }}</th><th>{{ __('Item') }}</th><th>{{ __('Batch') }}</th><th class="text-end">{{ __('Qty') }}</th><th>{{ __('Recorded by') }}</th><th>{{ __('Encoded') }}</th><th>{{ __('Notes') }}</th></tr></thead>
  <tbody>@forelse($rows as $t)<tr>
    <td class="text-nowrap">{{ $t->transaction_date->format('M d, Y') }}</td><td>{{ $t->station->name }} <span class="badge text-bg-light border">{{ $t->station->facilityLabel() }}</span></td><td>@include('partials.txtype', ['t' => $t->transaction_type])</td>
    <td>{{ $t->item->label() }}</td><td class="small">{{ $t->batch?->batch_number ?: '—' }}</td><td class="text-end fw-semibold">{{ $t->quantity }}</td><td>{{ $t->user->name }}</td>
    <td class="small text-muted text-nowrap">{{ $t->created_at->format('M d, Y H:i') }}</td>
    <td class="small">{{ $t->notes }}@if($t->approved_by)<div class="text-muted">{{ __('Approved by :name', ['name' => $t->approved_by]) }}</div>@endif</td></tr>
  @empty<tr><td colspan="9" class="text-center text-muted py-4">{{ __('No transactions found.') }}</td></tr>@endforelse</tbody></table></div>
  @if($rows->hasPages())<div class="card-footer bg-white">{{ $rows->links() }}</div>@endif
</div>
@endsection
