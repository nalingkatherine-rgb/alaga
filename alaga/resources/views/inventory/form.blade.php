@extends('layouts.app')
@section('title', $item->exists ? __('Edit item') : __('Add item'))
@section('content')
<h1 class="page-title">{{ $item->exists ? __('Edit item') : __('Add item') }}</h1>
<p class="page-sub">{{ __('Register each medicine or supply once. Stock is recorded through receipts.') }}</p>
<div class="card" style="max-width:720px"><div class="card-body">
<form method="POST" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" novalidate>
  @csrf @if($item->exists) @method('PUT') @endif
  <div class="row g-3">
    <div class="col-md-7"><label class="form-label" for="name">{{ __('Name') }}</label><input id="name" name="name" value="{{ old('name', $item->name) }}" class="form-control @error('name') is-invalid @enderror" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-5"><label class="form-label" for="brand">{{ __('Brand') }} <span class="text-muted small">({{ __('optional') }})</span></label><input id="brand" name="brand" value="{{ old('brand', $item->brand) }}" class="form-control @error('brand') is-invalid @enderror">@error('brand')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-4"><label class="form-label" for="unit">{{ __('Unit') }}</label><input id="unit" name="unit" value="{{ old('unit', $item->unit) }}" list="units" placeholder="tablet, bottle, box…" class="form-control @error('unit') is-invalid @enderror" required>
      <datalist id="units"><option>tablet</option><option>capsule</option><option>bottle</option><option>box</option><option>vial</option><option>sachet</option><option>piece</option></datalist>@error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-4"><label class="form-label" for="category_name">{{ __('Category') }}</label><input id="category_name" name="category_name" value="{{ old('category_name', $item->category->name ?? '') }}" list="cats" class="form-control @error('category_id') is-invalid @enderror" placeholder="{{ __('Pick or type a new one') }}">
      <datalist id="cats">@foreach($categories as $c)<option>{{ $c->name }}</option>@endforeach</datalist></div>
    <div class="col-md-4"><label class="form-label" for="low_stock_threshold">{{ __('Low-stock threshold') }}</label><input id="low_stock_threshold" type="number" min="0" name="low_stock_threshold" value="{{ old('low_stock_threshold', $item->low_stock_threshold) }}" class="form-control @error('low_stock_threshold') is-invalid @enderror" required>@error('low_stock_threshold')<div class="invalid-feedback">{{ $message }}</div>@enderror
      <div class="form-text">{{ __('Use the value approved by the responsible office.') }}</div></div>
  </div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">{{ __('Save item') }}</button><a href="{{ route('items.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a></div>
</form></div></div>
@endsection
