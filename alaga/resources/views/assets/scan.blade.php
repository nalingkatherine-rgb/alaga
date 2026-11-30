@extends('layouts.app')
@section('title', __('Scan QR'))
@section('content')
<h1 class="page-title">{{ __('Scan QR') }}</h1>
<p class="page-sub">{{ __('Point the device camera at an asset\'s QR label to open its record. Scanning is optional — you can also type the identifier.') }}</p>
<div class="row g-3">
  <div class="col-lg-6"><div class="card"><div class="card-header">{{ __('Camera') }}</div><div class="card-body text-center">
    <div id="reader"></div><div id="camMsg" class="small text-muted mt-2"></div>
    <button id="startBtn" class="btn btn-primary mt-2"><i class="bi bi-camera"></i> {{ __('Start camera') }}</button>
    <p class="small text-muted mt-3 mb-0">{{ __('Browsers allow the camera only on a secure connection (HTTPS or localhost).') }}</p></div></div></div>
  <div class="col-lg-6"><div class="card"><div class="card-header">{{ __('Type the identifier') }}</div><div class="card-body">
    <form method="GET" action="{{ route('assets.lookup') }}" class="d-flex gap-2"><input name="code" class="form-control @error('code') is-invalid @enderror" placeholder="e.g. AST-0001" aria-label="{{ __('Asset identifier') }}" required><button class="btn btn-primary">{{ __('Find') }}</button></form>
    @error('code')<div class="text-danger small mt-2">{{ $message }}</div>@enderror</div></div></div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/js/html5-qrcode.min.js') }}"></script>
<script>
(function(){
  var btn = document.getElementById('startBtn'), msg = document.getElementById('camMsg'), scanner = null, done = false;
  btn.addEventListener('click', function(){
    if (typeof Html5Qrcode === 'undefined') { msg.textContent = @json(__('Scanner could not load. Type the identifier instead.')); return; }
    scanner = new Html5Qrcode('reader'); btn.disabled = true; msg.textContent = @json(__('Starting camera…'));
    scanner.start({facingMode: 'environment'}, {fps: 10, qrbox: 230}, function(text){
      if (done) return; done = true;
      scanner.stop().catch(function(){}).then(function(){ location.href = @json(route('assets.lookup')) + '?code=' + encodeURIComponent(text); });
    }).then(function(){ msg.textContent = @json(__('Camera on. Hold the QR code inside the frame.')); })
      .catch(function(){ btn.disabled = false; msg.textContent = @json(__('Camera unavailable (needs permission and HTTPS). Type the identifier instead.')); });
  });
})();
</script>
@endpush
