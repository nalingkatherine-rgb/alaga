@extends('layouts.app')
@section('title', __('Settings'))
@section('content')
<h1 class="page-title">{{ __('Settings') }}</h1><p class="page-sub">{{ __('Alert rules approved by the responsible office.') }}</p>
<div class="card" style="max-width:560px"><div class="card-body">
<form method="POST" action="{{ route('settings.update') }}" novalidate>@csrf @method('PUT')
  <label class="form-label" for="expiry_alert_days">{{ __('Expiry alert days') }}</label>
  <div class="input-group"><input id="expiry_alert_days" type="number" min="1" max="365" name="expiry_alert_days" value="{{ old('expiry_alert_days', $days) }}" class="form-control @error('expiry_alert_days') is-invalid @enderror" required><span class="input-group-text">{{ __('days before expiry') }}</span>@error('expiry_alert_days')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="form-text">{{ __('Batches with stock are flagged when they reach this many days before expiry. Initial value: 90 days (the RHU proposed three months).') }}</div>
  <p class="small text-muted mt-3 mb-0">{{ __('The low-stock threshold of each item is set under Inventory → Edit item.') }}</p>
  <button class="btn btn-primary mt-3">{{ __('Save setting') }}</button>
</form></div></div>
@endsection
