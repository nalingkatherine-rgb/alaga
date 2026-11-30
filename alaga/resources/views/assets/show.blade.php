@extends('layouts.app')
@section('title', $asset->asset_code)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3 no-print">
  <div><h1 class="page-title">{{ $asset->name }}</h1><p class="page-sub mb-0">{{ $asset->asset_code }} · {{ $asset->station->name }}</p></div>
  <div class="d-flex gap-2"><a href="{{ route('assets.index') }}" class="btn btn-outline-secondary">{{ __('Back') }}</a>@if(auth()->user()->isAdmin() || (int) auth()->user()->bhs_station_id === (int) $asset->bhs_station_id)<a href="{{ route('assets.edit', $asset) }}" class="btn btn-primary"><i class="bi bi-pencil"></i> {{ __('Update record') }}</a>@endif</div>
</div>
<div class="row g-3">
  <div class="col-lg-4 no-print"><div class="card"><div class="card-header">{{ __('QR label') }}</div><div class="card-body">
    <div class="qr-box print-label"><div id="qr" aria-label="QR code for {{ $asset->asset_code }}"></div><div class="fw-bold mt-1">{{ $asset->asset_code }}</div><div class="small">{{ $asset->name }} · {{ $asset->station->name }}</div></div>
    <button class="btn btn-outline-primary w-100 mt-3" onclick="window.print()"><i class="bi bi-printer"></i> {{ __('Print QR label') }}</button>
    <p class="small text-muted mt-2 mb-0">{{ __('Attach the printed label to the equipment. Scanning it opens this record.') }}</p></div></div></div>
  <div class="col-lg-8">
    <div class="card mb-3 no-print"><div class="card-header">{{ __('Details') }}</div><div class="card-body"><dl class="row mb-0">
      <dt class="col-sm-4">{{ __('Category') }}</dt><dd class="col-sm-8">{{ $asset->asset_category ?: '—' }}</dd>
      <dt class="col-sm-4">{{ __('Description') }}</dt><dd class="col-sm-8">{{ $asset->description ?: '—' }}</dd>
      <dt class="col-sm-4">{{ __('Location') }}</dt><dd class="col-sm-8">{{ $asset->location }}</dd>
      <dt class="col-sm-4">{{ __('Custodian') }}</dt><dd class="col-sm-8">{{ $asset->custodian }}</dd>
      <dt class="col-sm-4">{{ __('Condition') }}</dt><dd class="col-sm-8">@include('partials.cond', ['c' => $asset->condition])</dd>
      <dt class="col-sm-4">{{ __('Status') }}</dt><dd class="col-sm-8">{{ __(\App\Models\Asset::STATUSES[$asset->status]) }}</dd></dl></div></div>
    <div class="card no-print"><div class="card-header">{{ __('Movement history') }}</div><div class="card-body"><ul class="timeline">
      @foreach($asset->movements as $m)<li><div class="fw-semibold">{{ $m->moved_at->format('M d, Y H:i') }} <span class="text-muted fw-normal">· {{ $m->mover->name }}</span></div>
        <div class="small">
          @if($m->from_location !== $m->to_location){{ __('Location:') }} {{ $m->from_location ?: '—' }} → <strong>{{ $m->to_location ?: '—' }}</strong><br>@endif
          @if($m->from_custodian !== $m->to_custodian){{ __('Custodian:') }} {{ $m->from_custodian ?: '—' }} → <strong>{{ $m->to_custodian ?: '—' }}</strong><br>@endif
          @if($m->old_condition !== $m->new_condition){{ __('Condition:') }} {{ $m->old_condition ? __(\App\Models\Asset::CONDITIONS[$m->old_condition] ?? $m->old_condition) : '—' }} → <strong>{{ __(\App\Models\Asset::CONDITIONS[$m->new_condition] ?? $m->new_condition) }}</strong><br>@endif
          @if($m->notes)<span class="text-muted">{{ $m->notes }}</span>@endif</div></li>@endforeach
    </ul></div></div>
  </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/js/qrcode-generator.js') }}"></script>
<script>
(function(){
  var qr = qrcode(0, 'M'); qr.addData(@json($asset->asset_code)); qr.make();
  document.getElementById('qr').innerHTML = qr.createSvgTag({cellSize: 6, margin: 2, scalable: true});
})();
</script>
@endpush
