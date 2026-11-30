@extends('layouts.app')
@section('title', $asset->exists ? __('Update asset') : __('Register asset'))
@section('content')
<h1 class="page-title">{{ $asset->exists ? __('Update asset') . ' ' . $asset->asset_code : __('Register asset') }}</h1>
<p class="page-sub">{{ $asset->exists ? __('A change in location, custodian or condition is added to the movement history.') : __('An identifier and QR code are generated when you save.') }}</p>
<div class="card" style="max-width:820px"><div class="card-body">
<form method="POST" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}" id="assetForm" novalidate>
  @csrf @if($asset->exists) @method('PUT') @endif
  @if(! auth()->user()->isAdmin())<div class="alert alert-info">{{ __('This equipment will be recorded at') }} <strong>{{ auth()->user()->station->name }}</strong> ({{ auth()->user()->station->facilityLabel() }}).</div>@endif
  <div class="row g-3">
    @if(! $asset->exists && auth()->user()->isAdmin())<div class="col-md-6"><label class="form-label" for="bhs_station_id">{{ __('Facility') }}</label><select id="bhs_station_id" name="bhs_station_id" class="form-select @error('bhs_station_id') is-invalid @enderror" required><option value="">{{ __('Choose facility') }}</option>@foreach($stations as $s)<option value="{{ $s->id }}" @selected(old('bhs_station_id')==$s->id)>{{ $s->name }} — {{ $s->facilityLabel() }}</option>@endforeach</select>@error('bhs_station_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>@endif
    <div class="col-md-6"><label class="form-label" for="name">{{ __('Name') }}</label><input id="name" name="name" value="{{ old('name', $asset->name) }}" class="form-control @error('name') is-invalid @enderror" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label" for="asset_category">{{ __('Category') }}</label><input id="asset_category" name="asset_category" list="acats" value="{{ old('asset_category', $asset->asset_category) }}" class="form-control"><datalist id="acats"><option>Furniture</option><option>Medical equipment</option><option>Cold chain</option><option>Office equipment</option></datalist></div>
    <div class="col-12"><label class="form-label" for="description">{{ __('Description') }}</label><textarea id="description" name="description" rows="2" class="form-control @error('description') is-invalid @enderror">{{ old('description', $asset->description) }}</textarea>@error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label" for="location">{{ __('Location') }}</label><input id="location" name="location" value="{{ old('location', $asset->location) }}" placeholder="{{ __('e.g. Treatment room') }}" aria-describedby="location-help" class="form-control @error('location') is-invalid @enderror" required><div id="location-help" class="form-text">{{ __('Enter the room or area where the equipment is kept.') }}</div>@error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label" for="custodian">{{ __('Custodian') }}</label><input id="custodian" name="custodian" value="{{ old('custodian', $asset->custodian) }}" placeholder="{{ __('Person accountable') }}" aria-describedby="custodian-help" class="form-control @error('custodian') is-invalid @enderror" required><div id="custodian-help" class="form-text">{{ __('Enter the person responsible for this equipment.') }}</div>@error('custodian')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label" for="condition">{{ __('Condition') }}</label><select id="condition" name="condition" class="form-select">@foreach(\App\Models\Asset::CONDITIONS as $k=>$v)<option value="{{ $k }}" @selected(old('condition', $asset->condition)===$k)>{{ __($v) }}</option>@endforeach</select></div>
    <div class="col-md-6"><label class="form-label" for="status">{{ __('Status') }}</label><select id="status" name="status" class="form-select">@foreach(\App\Models\Asset::STATUSES as $k=>$v)<option value="{{ $k }}" @selected(old('status', $asset->status)===$k)>{{ __($v) }}</option>@endforeach</select></div>
    @if($asset->exists)<div class="col-12"><label class="form-label" for="movement_note">{{ __('Note for the movement history') }} <span class="text-muted small">({{ __('optional') }})</span></label><input id="movement_note" name="movement_note" value="{{ old('movement_note') }}" class="form-control"></div>@endif
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">{{ $asset->exists ? __('Save update') : __('Register asset') }}</button><a href="{{ $asset->exists ? route('assets.show', $asset) : route('assets.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a></div>
</form></div></div>
@endsection
@push('scripts')
<script>
(function () {
  var form = document.getElementById('assetForm');
  form.addEventListener('submit', function (event) {
    if (!form.reportValidity()) { event.preventDefault(); return; }
    var details = [
      @json(__('Review this equipment record before saving?')),
      @json(__('Name')) + ': ' + form.querySelector('#name').value,
      @json(__('Location')) + ': ' + form.querySelector('#location').value,
      @json(__('Custodian')) + ': ' + form.querySelector('#custodian').value,
      @json(__('Condition')) + ': ' + form.querySelector('#condition').selectedOptions[0].text,
      @json(__('Status')) + ': ' + form.querySelector('#status').selectedOptions[0].text
    ];
    var facility = form.querySelector('#bhs_station_id');
    if (facility) details.push(@json(__('Facility')) + ': ' + facility.options[facility.selectedIndex].text);
    if (!window.confirm(details.join('\n'))) event.preventDefault();
  });
})();
</script>
@endpush
