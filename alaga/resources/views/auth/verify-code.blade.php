@extends('layouts.guest')
@section('title', __('Reset password'))
@section('content')
<h2 class="h5 fw-bold mb-1">{{ __('Create a new password') }}</h2>
<p class="text-muted small">{{ __('Enter the six-digit code sent to your registered email, then choose a new password.') }}</p>
<form method="POST" action="{{ route('password.code.update') }}" novalidate>
  @csrf
  <div class="mb-3">
    <label class="form-label" for="code">{{ __('Verification code') }}</label>
    <input id="code" type="text" name="code" value="{{ old('code') }}" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" class="form-control @error('code') is-invalid @enderror" required>
    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="mb-3">
    <label class="form-label" for="password">{{ __('New password') }} <span class="text-muted small">{{ __('(at least 12 characters)') }}</span></label>
    <input id="password" type="password" name="password" minlength="12" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="mb-3">
    <label class="form-label" for="password_confirmation">{{ __('Confirm new password') }}</label>
    <input id="password_confirmation" type="password" name="password_confirmation" minlength="12" class="form-control" required autocomplete="new-password">
  </div>
  <button class="btn btn-primary w-100">{{ __('Verify code and reset password') }}</button>
</form>
<div class="text-center mt-3 small"><a href="{{ route('password.request') }}">{{ __('Request a new code') }}</a></div>
@endsection
