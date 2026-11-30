@extends('layouts.app')
@section('title', $user->exists ? __('Edit user') : __('Add user'))
@section('content')
<h1 class="page-title">{{ $user->exists ? __('Edit user') : __('Add user') }}</h1>
<p class="page-sub">{{ $user->exists ? __('Leave the password empty to keep it. Enter a new one (12+ characters) to reset a forgotten password.') : __('This account is active immediately. Use an RHU Supervisor account for RHU nurses or midwives who oversee barangay BHSs.') }}</p>
<div class="card" style="max-width:640px"><div class="card-body">
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" novalidate>@csrf @if($user->exists) @method('PUT') @endif
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="name">{{ __('Name') }}</label><input id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label" for="email">{{ __('Email') }}</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label" for="role">{{ __('User role') }}</label><select id="role" name="role" class="form-select @error('role') is-invalid @enderror">@foreach(['bhs_personnel'=>'BHS Personnel','rhu_supervisor'=>'RHU Nurse / Midwife Supervisor','administrator'=>'System Administrator'] as $k=>$v)<option value="{{ $k }}" @selected(old('role', $user->role)===$k)>{{ __($v) }}</option>@endforeach</select>@error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6" id="facility-field"><label class="form-label" for="bhs_station_id">{{ __('Assigned facility') }}</label><select id="bhs_station_id" name="bhs_station_id" class="form-select @error('bhs_station_id') is-invalid @enderror"><option value="">{{ __('Choose facility') }}</option>@foreach($stations as $s)<option value="{{ $s->id }}" data-facility-type="{{ $s->facility_type }}" @selected(old('bhs_station_id', $user->bhs_station_id)==$s->id)>{{ $s->name }} — {{ $s->facilityLabel() }}</option>@endforeach</select>@error('bhs_station_id')<div class="invalid-feedback">{{ $message }}</div>@enderror<div id="facility-help" class="form-text">{{ __('BHWs are assigned to a BHS. RHU supervisors are assigned to the RHU.') }}</div></div>
    <div class="col-12"><label class="form-label" for="password">{{ $user->exists ? __('New password') : __('Initial password') }}</label><input id="password" type="password" name="password" minlength="12" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" {{ $user->exists ? '' : 'required' }}>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">{{ __('Save') }}</button><a href="{{ route('users.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a></div>
</form></div></div>
@endsection
@push('scripts')
<script>
(function () {
  var role = document.getElementById('role');
  var facilityField = document.getElementById('facility-field');
  var facility = document.getElementById('bhs_station_id');
  var help = document.getElementById('facility-help');
  function updateFacilityChoices() {
    var requiredType = role.value === 'bhs_personnel' ? 'bhs' : (role.value === 'rhu_supervisor' ? 'rhu' : null);
    facilityField.classList.toggle('d-none', role.value === 'administrator');
    facility.disabled = role.value === 'administrator';
    facility.required = role.value !== 'administrator';
    help.textContent = role.value === 'rhu_supervisor'
      ? @json(__('RHU supervisors can view all barangay BHSs and record stock/assets at the RHU.'))
      : @json(__('BHWs are assigned to one barangay BHS.'));
    Array.from(facility.options).forEach(function (option) {
      if (!option.value) return;
      option.hidden = requiredType !== null && option.dataset.facilityType !== requiredType;
      option.disabled = option.hidden;
    });
    if (facility.selectedOptions[0] && facility.selectedOptions[0].disabled) facility.value = '';
  }
  role.addEventListener('change', updateFacilityChoices);
  updateFacilityChoices();
})();
</script>
@endpush
