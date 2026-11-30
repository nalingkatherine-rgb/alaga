@extends('layouts.app')
@section('title', __('Demo (Practice)'))
@section('content')
<h1 class="page-title">{{ __('Demo — practice page') }}</h1>
<p class="page-sub">{{ __('Practice stock tasks with sample items.') }} <strong>{{ __('Changes here are never saved to the real inventory.') }}</strong></p>
<div class="row g-3 mb-3">
  <div class="col-lg-8"><div class="row g-3" id="cards"></div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-header">{{ __('4-step guide') }}</div><div class="card-body"><ol class="mb-0 ps-3">
    <li class="mb-2"><strong>{{ __('Receive') }}</strong> — {{ __('press “Receive +10” on a sample card, as you would after a delivery.') }}</li>
    <li class="mb-2"><strong>{{ __('Issue') }}</strong> — {{ __('press “Issue −5” to give out stock. It cannot go below zero.') }}</li>
    <li class="mb-2"><strong>{{ __('Watch the status') }}</strong> — {{ __('the badge changes at the low-stock threshold.') }}</li>
    <li><strong>{{ __('Read the alert') }}</strong> — {{ __('the expiry alert below shows what a flagged batch looks like.') }}</li></ol></div></div></div>
</div>
<div class="alert alert-warning d-flex align-items-center gap-2"><i class="bi bi-hourglass-split fs-4"></i><div><strong>{{ __('Sample expiry alert:') }}</strong> Paracetamol 500 mg · Lot DEMO-77 · 38 units · expires in 21 days (flag set at 90 days).</div></div>
<form method="POST" action="{{ route('demo.complete') }}">@csrf
  <button class="btn btn-primary">{{ __('I finished the practice') }}</button>
  @if(auth()->user()->has_completed_practice_tutorial)<span class="badge text-bg-success ms-2">{{ __('Completed') }}</span>@endif</form>
@endsection
@push('scripts')
<script>
(function(){
  var items = [{n:'Amoxicillin 500 mg', u:'capsule', q:120, t:50},{n:'Oral rehydration salts', u:'sachet', q:50, t:50},{n:'Paracetamol 500 mg', u:'tablet', q:18, t:40}];
  var host = document.getElementById('cards');
  function status(i){ return i.q === 0 ? [@json(__('Stockout')),'danger'] : (i.q <= i.t ? [i.q === i.t ? @json(__('At threshold')) : @json(__('Low stock')),'warning'] : [@json(__('In range')),'success']); }
  function render(){
    host.innerHTML = '';
    items.forEach(function(i, k){
      var s = status(i), col = document.createElement('div'); col.className = 'col-md-4';
      col.innerHTML = '<div class="card h-100"><div class="card-body"><div class="fw-semibold">' + i.n + '</div><div class="display-6 my-2">' + i.q + '</div>' +
        '<div class="small text-muted mb-2">' + i.u + '(s) · threshold ' + i.t + '</div><span class="badge text-bg-' + s[1] + '">' + s[0] + '</span>' +
        '<div class="d-flex gap-2 mt-3"><button class="btn btn-sm btn-primary" data-k="' + k + '" data-d="10">' + @json(__('Receive +10')) + '</button><button class="btn btn-sm btn-outline-primary" data-k="' + k + '" data-d="-5">' + @json(__('Issue −5')) + '</button></div></div></div>';
      host.appendChild(col);
    });
  }
  host.addEventListener('click', function(e){
    var b = e.target.closest('button'); if (!b) return;
    var i = items[+b.dataset.k]; i.q = Math.max(0, i.q + (+b.dataset.d)); render();
  });
  render();
})();
</script>
@endpush
