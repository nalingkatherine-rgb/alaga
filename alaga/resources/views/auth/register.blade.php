@extends('layouts.guest')
@section('title', __('Create account'))
@section('content')
<h2 class="h5 fw-bold mb-1">{{ __('Create account') }}</h2>
<p class="text-muted">{{ __('For Barangay Health Workers. After approval, an administrator assigns your BHS and activates your account.') }}</p>
<form method="POST" action="{{ route('register.store') }}" novalidate>
  @csrf
  <div class="mb-3"><label class="form-label" for="name">{{ __('Full name') }}</label>
    <input id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="mb-3"><label class="form-label" for="email">{{ __('Work email') }}</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="mb-3"><label class="form-label" for="bhs_station_id">{{ __('Your barangay health station (BHS)') }}</label>
    <select id="bhs_station_id" name="bhs_station_id" class="form-select @error('bhs_station_id') is-invalid @enderror" required>
      <option value="">{{ __('Choose your BHS') }}</option>
      @foreach($stations as $s)<option value="{{ $s->id }}" @selected(old('bhs_station_id') == $s->id)>{{ $s->name }}</option>@endforeach
    </select>
    @error('bhs_station_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="mb-3"><label class="form-label" for="password">{{ __('Password') }} <span class="text-muted small">{{ __('(at least 12 characters)') }}</span></label>
    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required minlength="12" autocomplete="new-password">
    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="mb-3"><label class="form-label" for="password_confirmation">{{ __('Confirm password') }}</label>
    <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
  <button class="btn btn-primary w-100">{{ __('Create account') }}</button>
</form>
<div class="text-center mt-3 small"><a href="{{ route('login') }}">{{ __('Back to log in') }}</a></div>
@endsection
