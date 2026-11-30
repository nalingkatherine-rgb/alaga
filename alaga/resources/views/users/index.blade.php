@extends('layouts.app')
@section('title', __('User Accounts'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div><h1 class="page-title">{{ __('User Accounts') }}</h1><p class="page-sub mb-0">{{ __('Approve BHW registrations, assign a BHS, and manage staff access.') }} {{ __('Accounts with activity history must be deactivated instead of deleted.') }}</p></div>
  <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> {{ __('Add user') }}</a>
</div>
@if($errors->any() && ! $errors->has('toggle'))<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if($users->contains(fn ($usr) => $usr->role === 'bhs_personnel' && $usr->station?->facility_type === \App\Models\BhsStation::TYPE_RHU))
  <div class="alert alert-warning">{{ __('A BHS Personnel account is assigned to an RHU. Edit that account and choose the correct BHS, or change the role to RHU Supervisor if appropriate.') }}</div>
@endif
<div class="card"><div class="table-responsive"><table class="table mb-0">
  <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('Facility') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead><tbody>
  @foreach($users as $usr)<tr>
    <td class="fw-semibold">{{ $usr->name }}</td><td>{{ $usr->email }}</td><td>{{ __($usr->roleLabel()) }}</td><td>{{ $usr->station ? $usr->station->name . ' — ' . $usr->station->facilityLabel() : __('All facilities') }}</td>
    <td>@if($usr->approval_status === 'pending')<span class="badge text-bg-warning">{{ __('Pending approval') }}</span>@elseif($usr->approval_status === 'rejected')<span class="badge text-bg-danger">{{ __('Rejected') }}</span>@elseif($usr->is_active)<span class="badge text-bg-success">{{ __('Active') }}</span>@else<span class="badge text-bg-secondary">{{ __('Inactive') }}</span>@endif</td>
    <td class="text-end text-nowrap">
      @if($usr->approval_status === 'pending')
        <form method="POST" action="{{ route('users.approve', $usr) }}" class="d-inline-flex flex-wrap gap-2 align-items-center">@csrf
          <input type="hidden" name="role" value="bhs_personnel">
          <label class="visually-hidden" for="approval-station-{{ $usr->id }}">{{ __('Assign BHS') }}</label>
          <select id="approval-station-{{ $usr->id }}" name="bhs_station_id" class="form-select" style="width:auto" required>
            <option value="">{{ __('Choose BHS') }}</option>
            @foreach($bhsStations as $s)<option value="{{ $s->id }}" @selected($usr->bhs_station_id == $s->id)>{{ $s->name }}</option>@endforeach
          </select>
          <button class="btn btn-success">{{ __('Approve BHW') }}</button></form>
        <form method="POST" action="{{ route('users.reject', $usr) }}" class="d-inline" onsubmit="return confirm(@js(__('Reject this registration?')))">@csrf<button class="btn btn-outline-danger">{{ __('Reject') }}</button></form>
      @else
        <a href="{{ route('users.edit', $usr) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i> {{ __('Edit / reset password') }}</a>
        @if($usr->id !== auth()->id())<form method="POST" action="{{ route('users.toggle', $usr) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-{{ $usr->is_active ? 'danger' : 'success' }}">{{ $usr->is_active ? __('Deactivate') : __('Activate') }}</button></form>@endif
      @endif
      @if($usr->id !== auth()->id())
        @if($usr->stock_transactions_count === 0 && $usr->asset_movements_count === 0)
          <form method="POST" action="{{ route('users.destroy', $usr) }}" class="d-inline" onsubmit="return confirm(@js(__('Delete this account permanently? This cannot be undone.')))">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> {{ __('Delete account') }}</button></form>
        @else
          <span class="small text-muted">{{ __('Has records; deactivate instead') }}</span>
        @endif
      @endif
    </td></tr>@endforeach
  </tbody></table></div></div>
@endsection
