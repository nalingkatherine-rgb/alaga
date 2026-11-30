@extends('layouts.guest')
@section('title', __('Forgot your password?'))
@section('content')
<h2 class="h5 fw-bold mb-1">{{ __('Forgot your password?') }}</h2>
<p class="text-muted small">{{ __('Enter your registered email to receive a six-digit verification code.') }}</p>
<form method="POST" action="{{ route('password.email') }}" novalidate>
  @csrf
  <div class="mb-3"><label class="form-label" for="email">{{ __('Email') }}</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <button class="btn btn-primary w-100">{{ __('Send verification code') }}</button>
</form>
<div class="text-center mt-3 small"><a href="{{ route('login') }}">{{ __('Back to log in') }}</a></div>
@endsection
