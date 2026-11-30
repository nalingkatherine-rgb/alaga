@extends('layouts.app')
@section('title', __('Asset Management'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div><h1 class="page-title">{{ __('Asset Management') }}</h1><p class="page-sub mb-0">{{ __('Equipment with identifier, location, custodian, condition and movement history.') }}</p></div>
  <div class="d-flex gap-2"><a href="{{ route('assets.scan') }}" class="btn btn-outline-primary"><i class="bi bi-upc-scan"></i> {{ __('Scan QR') }}</a><a href="{{ route('assets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('Register asset') }}</a></div>
</div>
<div class="card mb-3"><div class="card-body py-2"><form method="GET" class="row g-2 align-items-center">
  <div class="col-12 col-md"><input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="{{ __('Search code, name, custodian or location') }}" aria-label="{{ __('Search') }}"></div>
  <div class="col-6 col-md-auto"><select name="status" class="form-select form-select-sm" aria-label="{{ __('Status') }}"><option value="">{{ __('All statuses') }}</option>@foreach(\App\Models\Asset::STATUSES as $k=>$v)<option value="{{ $k }}" @selected(request('status')===$k)>{{ __($v) }}</option>@endforeach</select></div>
  <div class="col-6 col-md-auto">@include('partials.station-filter')</div>
  <div class="col-auto"><button class="btn btn-sm btn-primary">{{ __('Search') }}</button></div>
</form></div></div>
<div class="card"><div class="table-responsive"><table class="table mb-0">
  <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Name') }}</th><th>{{ __('Facility') }}</th><th>{{ __('Location') }}</th><th>{{ __('Custodian') }}</th><th>{{ __('Condition') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead><tbody>
  @forelse($assets as $a)<tr><td class="text-nowrap fw-semibold">{{ $a->asset_code }}</td><td>{{ $a->name }}@if($a->asset_category)<div class="small text-muted">{{ $a->asset_category }}</div>@endif</td><td>{{ $a->station->name }} <span class="badge text-bg-light border">{{ $a->station->facilityLabel() }}</span></td><td>{{ $a->location }}</td><td>{{ $a->custodian }}</td>
    <td>@include('partials.cond', ['c' => $a->condition])</td><td><span class="badge text-bg-light border">{{ __(\App\Models\Asset::STATUSES[$a->status]) }}</span></td>
    <td class="text-end"><a href="{{ route('assets.show', $a) }}" class="btn btn-sm btn-outline-primary">{{ __('Open') }}</a></td></tr>
  @empty<tr><td colspan="8" class="text-center text-muted py-4">{{ __('No assets found.') }}</td></tr>@endforelse</tbody></table></div>
  @if($assets->hasPages())<div class="card-footer bg-white">{{ $assets->links() }}</div>@endif</div>
@endsection
