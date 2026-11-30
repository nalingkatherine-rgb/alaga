@extends('layouts.app')
@section('title', __('New stock transaction'))
@section('content')
@php $t = old('transaction_type', $type); $admin = auth()->user()->isAdmin(); @endphp
<h1 class="page-title">{{ __('New stock transaction') }}</h1>
<p class="page-sub">{{ __('Record supplies received, given out, or removed. Do not enter patient names or clinical information.') }}</p>
<div class="card" style="max-width:820px"><div class="card-body">
<form method="POST" action="{{ route('transactions.store') }}" id="txForm" novalidate>
  @csrf
  @unless($admin)<div class="alert alert-info">{{ __('This transaction will be recorded at') }} <strong>{{ auth()->user()->station->name }}</strong> ({{ auth()->user()->station->facilityLabel() }}).</div>@endunless
  <div class="btn-group mb-3" role="group" aria-label="{{ __('Transaction type') }}">
    @foreach(['receipt'=>['Receipt','bi-box-arrow-in-down'],'issue'=>['Issue','bi-box-arrow-up'],'adjustment'=>['Adjustment (expired / damaged)','bi-trash3']] as $k=>[$l,$ic])
      <input type="radio" class="btn-check" name="transaction_type" id="t_{{ $k }}" value="{{ $k }}" @checked($t===$k)><label class="btn btn-outline-primary" for="t_{{ $k }}"><i class="bi {{ $ic }}"></i> {{ __($l) }}</label>
    @endforeach
  </div>
  <div id="transaction-guide" class="alert alert-info py-2" role="status" aria-live="polite"></div>
  <div class="row g-3">
    @if($admin)<div class="col-md-6"><label class="form-label" for="bhs_station_id">{{ __('Facility') }}</label><select id="bhs_station_id" name="bhs_station_id" class="form-select @error('bhs_station_id') is-invalid @enderror" required><option value="">{{ __('Choose facility') }}</option>@foreach($stations as $s)<option value="{{ $s->id }}" @selected(old('bhs_station_id')==$s->id)>{{ $s->name }} — {{ $s->facilityLabel() }}</option>@endforeach</select>@error('bhs_station_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>@endif
    <div class="col-md-{{ $admin ? 6 : 8 }}"><label class="form-label" for="item_id">{{ __('Item') }}</label><select id="item_id" name="item_id" class="form-select @error('item_id') is-invalid @enderror" required><option value="">{{ __('Select item…') }}</option>@foreach($items as $i)<option value="{{ $i->id }}" @selected(old('item_id', $item_id)==$i->id)>{{ $i->label() }} — {{ $i->unit }}</option>@endforeach</select>@error('item_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-{{ $admin ? 6 : 4 }}"><label class="form-label" for="quantity">{{ __('Quantity') }}</label><input id="quantity" type="number" min="1" name="quantity" value="{{ old('quantity') }}" class="form-control @error('quantity') is-invalid @enderror" required>@error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label" for="transaction_date">{{ __('Transaction date') }} <span class="text-muted small">({{ __('actual date; may be earlier than today after an outage') }})</span></label><input id="transaction_date" type="date" name="transaction_date" max="{{ today()->toDateString() }}" value="{{ old('transaction_date', today()->toDateString()) }}" class="form-control @error('transaction_date') is-invalid @enderror" required>@error('transaction_date')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>

    <div class="col-12 grp grp-receipt"><div class="row g-3">
      <div class="col-md-4"><label class="form-label" for="batch_number">{{ __('Batch / lot number') }}</label><input id="batch_number" name="batch_number" value="{{ old('batch_number') }}" class="form-control @error('batch_number') is-invalid @enderror" required>@error('batch_number')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
      <div class="col-md-4"><label class="form-label" for="expiry_date">{{ __('Expiry date') }}</label><input id="expiry_date" type="date" name="expiry_date" value="{{ old('expiry_date') }}" class="form-control @error('expiry_date') is-invalid @enderror">@error('expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
      <div class="col-md-4"><label class="form-label" for="source">{{ __('Source') }}</label><input id="source" name="source" list="sources" value="{{ old('source') }}" placeholder="{{ __('DOH, Province, LGU, Donation') }}" class="form-control @error('source') is-invalid @enderror" required><datalist id="sources"><option>DOH</option><option>Province</option><option>LGU / MHO</option><option>RHU</option><option>Donation</option></datalist>@error('source')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    </div></div>

    <div class="col-12 grp grp-adjustment"><div class="row g-3">
      <div class="col-md-12"><label class="form-label" for="batch_id">{{ __('Batch to remove from') }}</label><select id="batch_id" name="batch_id" class="form-select @error('batch_id') is-invalid @enderror" data-old="{{ old('batch_id') }}" required><option value="">{{ __('Choose an item and facility first') }}</option></select>@error('batch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
      <div class="col-md-7"><label class="form-label" for="reason">{{ __('Reason') }}</label><input id="reason" name="reason" value="{{ old('reason') }}" placeholder="{{ __('Expired / damaged / …') }}" class="form-control @error('reason') is-invalid @enderror" required>@error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
      <div class="col-md-5"><label class="form-label" for="approved_by">{{ __('Approved by') }}</label><input id="approved_by" name="approved_by" value="{{ old('approved_by') }}" placeholder="{{ __('e.g. midwife’s name') }}" class="form-control @error('approved_by') is-invalid @enderror" required>@error('approved_by')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    </div></div>

    <div class="col-12 grp grp-issue grp-receipt"><label class="form-label" for="notes">{{ __('Notes') }} <span class="text-muted small">({{ __('optional — no patient names') }})</span></label><input id="notes" name="notes" value="{{ old('notes') }}" class="form-control @error('notes') is-invalid @enderror">@error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  </div>
  <div class="alert alert-info small mt-3 mb-0 grp grp-issue"><i class="bi bi-info-circle"></i> {{ __('The system issues from the batch with the earliest expiry first, skips expired batches, and refuses an issue larger than the non-expired stock on hand.') }}</div>
  <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">{{ __('Save transaction') }}</button><a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a></div>
</form></div></div>
@endsection
@push('scripts')
<script>
(function(){
  var f = document.getElementById('txForm');
  var guide = document.getElementById('transaction-guide');
  var guidance = {
    receipt: @json(__('Receipt guide: Enter the quantity received. Add the batch/lot number and expiry date from the package when available.')),
    issue: @json(__('Issue guide: Give out supplies. The system uses the batch that expires soonest and skips expired stock.')),
    adjustment: @json(__('Adjustment guide: Use only for expired or damaged stock. Enter the reason and the approving midwife or supervisor.'))
  };
  function type(){ return f.querySelector('input[name=transaction_type]:checked').value; }
  function toggle(){
    var t = type();
    guide.textContent = guidance[t];
    f.querySelectorAll('.grp').forEach(function(g){
      var on = g.classList.contains('grp-' + t);
      g.style.display = on ? '' : 'none';
      g.querySelectorAll('input,select').forEach(function(i){ i.disabled = !on; });
    });
    if (t === 'adjustment') loadBatches();
  }
  function loadBatches(){
    var sel = document.getElementById('batch_id'), item = document.getElementById('item_id').value, st = document.getElementById('bhs_station_id');
    if (!item || (st && !st.value)) { sel.innerHTML = '<option value="">' + @json(__('Choose an item and facility first')) + '</option>'; return; }
    fetch(@json(route('transactions.batches')) + '?item_id=' + encodeURIComponent(item) + '&station=' + (st ? encodeURIComponent(st.value) : ''), {headers:{'Accept':'application/json'}})
      .then(function(r){ return r.json(); }).then(function(rows){
        sel.innerHTML = rows.length ? '<option value="">' + @json(__('Select batch…')) + '</option>' : '<option value="">' + @json(__('No batches with stock')) + '</option>';
        rows.forEach(function(b){ var o = document.createElement('option'); o.value = b.id; o.textContent = b.label; if (String(b.id) === sel.dataset.old) o.selected = true; sel.appendChild(o); });
      });
  }
  f.querySelectorAll('input[name=transaction_type]').forEach(function(r){ r.addEventListener('change', toggle); });
  ['item_id','bhs_station_id'].forEach(function(id){ var e = document.getElementById(id); if (e) e.addEventListener('change', function(){ if (type() === 'adjustment') loadBatches(); }); });
  f.addEventListener('submit', function(event){
    if (!f.reportValidity()) { event.preventDefault(); return; }
    var selectedType = f.querySelector('input[name=transaction_type]:checked').nextElementSibling.textContent.trim();
    var selectedItem = f.querySelector('#item_id');
    var selectedFacility = f.querySelector('#bhs_station_id');
    var details = [
      @json(__('Review this stock transaction before saving?')),
      @json(__('Type')) + ': ' + selectedType,
      @json(__('Item')) + ': ' + selectedItem.options[selectedItem.selectedIndex].text,
      @json(__('Quantity')) + ': ' + f.querySelector('#quantity').value,
      @json(__('Transaction date')) + ': ' + f.querySelector('#transaction_date').value
    ];
    if (selectedFacility) details.push(@json(__('Facility')) + ': ' + selectedFacility.options[selectedFacility.selectedIndex].text);
    if (type() === 'receipt') {
      details.push(@json(__('Batch / lot number')) + ': ' + f.querySelector('#batch_number').value);
      details.push(@json(__('Source')) + ': ' + f.querySelector('#source').value);
    } else if (type() === 'adjustment') {
      details.push(@json(__('Batch')) + ': ' + f.querySelector('#batch_id').selectedOptions[0].text);
      details.push(@json(__('Reason')) + ': ' + f.querySelector('#reason').value);
      details.push(@json(__('Approved by')) + ': ' + f.querySelector('#approved_by').value);
    }
    if (!window.confirm(details.join('\n') + '\n' + @json(__('Please check the item and quantity before confirming.')))) event.preventDefault();
  });
  toggle();
})();
</script>
@endpush
