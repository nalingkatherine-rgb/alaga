@extends('layouts.app')
@section('title', __('Reports'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3 no-print">
  <div><h1 class="page-title">{{ __('Reports') }}</h1><p class="page-sub mb-0">{{ __('For local monitoring. They reflect recorded data and do not replace official accounting, procurement or DOH reports.') }}</p></div>
  <div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="#" onclick="window.print();return false"><i class="bi bi-printer"></i> {{ __('Print') }}</a>
    <a class="btn btn-primary" href="{{ route('reports.export', ['type' => $type, 'station' => $sid]) }}"><i class="bi bi-download"></i> {{ __('Export CSV') }}</a></div>
</div>
<ul class="nav nav-pills mb-3 no-print">@foreach($types as $k => $label)<li class="nav-item"><a class="nav-link {{ $type === $k ? 'active' : '' }}" style="{{ $type === $k ? 'background:var(--al-primary)' : '' }}" href="{{ route('reports.index', ['type' => $k, 'station' => $sid]) }}">{{ __($label) }}</a></li>@endforeach</ul>
<form method="GET" class="mb-3 no-print"><input type="hidden" name="type" value="{{ $type }}">@include('partials.station-filter')</form>
<div class="card print-area"><div class="card-header">{{ __($types[$type]) }} <span class="text-muted fw-normal small">· {{ now()->format('M d, Y H:i') }} · {{ count($rows) }} row(s)</span></div>
  <div class="table-responsive"><table class="table mb-0"><thead><tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>
  @forelse($rows as $r)<tr>@foreach($r as $cell)<td>{{ $cell }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($headers) }}" class="text-center text-muted py-4">{{ __('No records match.') }}</td></tr>@endforelse
  </tbody></table></div></div>
@endsection
