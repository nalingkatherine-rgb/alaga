<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title') · ALAGA</title>
  <link rel="stylesheet" href="{{ asset('vendor/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/css/bootstrap-icons.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/alaga.css') }}">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="text-center text-white mb-3">
      <div class="d-inline-grid rounded-3 p-2 mb-2" style="background:rgba(255,255,255,.15);font-size:1.8rem"><i class="bi bi-heart-pulse"></i></div>
      <h1 class="h4 mb-0 fw-bold">ALAGA</h1>
      <div class="small opacity-75">Automated Logistics and Asset Governance<br>for Barangay Health Stations</div>
    </div>
    <div class="card"><div class="card-body p-4">
      @if(session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
      @yield('content')
      @include('partials.preferences')
    </div></div>
    <div class="text-center text-white-50 small mt-3">Marinduque State University · BSIS Capstone</div>
  </div>
</div>
<script src="{{ asset('vendor/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/alaga-accessibility.js') }}" defer></script>
</body>
</html>
