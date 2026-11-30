@extends('layouts.app')
@section('title', __('Change password'))
@section('content')
<h1 class="page-title">{{ __('Change password') }}</h1>
<p class="page-sub">{{ __('Update your password to keep your account secure.') }}</p>
<div class="card" style="max-width:560px"><div class="card-body">
  <form method="POST" action="{{ route('account.password.update') }}" novalidate>
    @csrf
    @method('PUT')
    <div class="mb-3">
      <label class="form-label" for="current_password">{{ __('Current password') }}</label>
      <input id="current_password" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
      @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
    <button class="btn btn-primary">{{ __('Save password') }}</button>
  </form>
</div></div>
@endsection
