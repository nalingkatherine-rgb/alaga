@if(auth()->user()->canViewAllFacilities())
  <select name="station" class="form-select" style="max-width:280px" onchange="this.form.submit()" aria-label="{{ __('Filter by facility') }}">
    <option value="">{{ __('All permitted facilities') }}</option>
    @foreach($stations as $s)<option value="{{ $s->id }}" @selected((string)($sid ?? '') === (string)$s->id)>{{ $s->name }} — {{ $s->facilityLabel() }}</option>@endforeach
  </select>
@endif
