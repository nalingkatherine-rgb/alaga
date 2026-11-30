@extends('layouts.guest')
@section('title', __('Log in'))
@section('content')
<h2 class="h5 fw-bold mb-3">{{ __('Sign in') }}</h2>
<form method="POST" action="{{ route('login.attempt') }}" novalidate>
  @csrf
  <div class="mb-3"><label class="form-label" for="email">{{ __('Email') }}</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="username">
    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="mb-3"><label class="form-label" for="password">{{ __('Password') }}</label>
    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">{{ __('Remember me') }}</label></div>
    <a href="{{ route('password.request') }}" class="small">{{ __('Forgot your password?') }}</a>
  </div>
  <button class="btn btn-primary w-100">{{ __('Log in') }}</button>
</form>
<div class="text-center mt-3 small">{{ __('No account yet?') }} <a href="{{ route('register') }}">{{ __('Create account') }}</a></div>
@endsection
