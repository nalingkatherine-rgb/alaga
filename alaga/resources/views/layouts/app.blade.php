<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'ALAGA') · ALAGA</title>
  <link rel="stylesheet" href="{{ asset('vendor/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/css/bootstrap-icons.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/alaga.css') }}">
  @stack('head')
</head>
<body>
@php $u = auth()->user(); $nav = fn ($p) => request()->routeIs($p) ? 'active' : ''; @endphp
<div class="app-shell">
  <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="{{ __('Main navigation') }}">
    <div class="offcanvas-body">
      <a class="sidebar-brand" href="{{ route('dashboard') }}">
        <span class="logo"><i class="bi bi-heart-pulse"></i></span>
        <span><strong>ALAGA</strong><small>BARANGAY HEALTH STATIONS</small></span>
      </a>
      <nav class="nav flex-column">
        <a class="nav-link {{ $nav('dashboard') }}" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2"></i> {{ __('Dashboard') }}</a>
        <div class="nav-label">{{ __('Logistics') }}</div>
        <a class="nav-link {{ $nav('items.*') }}" href="{{ route('items.index') }}"><i class="bi bi-box-seam"></i> {{ __('Inventory') }}</a>
        <a class="nav-link {{ $nav('transactions.*') }}" href="{{ route('transactions.index') }}"><i class="bi bi-arrow-left-right"></i> {{ __('Stock Transactions') }}</a>
        <a class="nav-link {{ $nav('alerts.*') }}" href="{{ route('alerts.index') }}"><i class="bi bi-bell"></i> {{ __('Alerts') }}</a>
        <div class="nav-label">{{ __('Assets') }}</div>
        <a class="nav-link {{ $nav('assets.*') }}" href="{{ route('assets.index') }}"><i class="bi bi-qr-code"></i> {{ __('Asset Management') }}</a>
        <a class="nav-link {{ $nav('reports.*') }}" href="{{ route('reports.index') }}"><i class="bi bi-file-earmark-bar-graph"></i> {{ __('Reports') }}</a>
        <a class="nav-link {{ $nav('demo') }}" href="{{ route('demo') }}"><i class="bi bi-mortarboard"></i> {{ __('Demo (Practice)') }}</a>
        @if($u->isAdmin())
          <div class="nav-label">{{ __('System') }}</div>
          <a class="nav-link {{ $nav('settings.*') }}" href="{{ route('settings.edit') }}"><i class="bi bi-sliders"></i> {{ __('Settings') }}</a>
          <a class="nav-link {{ $nav('users.*') }}" href="{{ route('users.index') }}"><i class="bi bi-people"></i> {{ __('User Accounts') }}</a>
        @endif
        <div class="nav-label">{{ __('Account') }}</div>
        <a class="nav-link {{ $nav('account.password.*') }}" href="{{ route('account.password.edit') }}"><i class="bi bi-key"></i> {{ __('Change password') }}</a>
      </nav>
      <div class="sidebar-foot">
        @include('partials.preferences')
        <div class="text-white fw-semibold text-truncate">{{ $u->name }}</div>
        <div>{{ $u->isRhuSupervisor() ? __('RHU Supervisor') : $u->roleLabel() }}@if($u->station) · {{ $u->station->name }}@endif</div>
      </div>
    </div>
  </aside>

  <div class="main">
    <header class="topbar no-print">
      <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="{{ __('Open menu') }}"><i class="bi bi-list"></i></button>
      <div class="fw-semibold d-none d-sm-block">@yield('title')</div>
      @if(request()->routeIs('dashboard'))
      <form method="GET" action="{{ route('items.index') }}" class="topbar-search d-none d-lg-flex" role="search">
        <div class="input-group">
          <input type="search" name="q" class="form-control" placeholder="{{ __('Search name, brand or item code') }}" aria-label="{{ __('Search') }}">
          <button class="btn btn-outline-secondary" type="submit" aria-label="{{ __('Search') }}" title="{{ __('Search') }}"><i class="bi bi-search" aria-hidden="true"></i></button>
        </div>
      </form>
      @endif
      <div class="ms-auto d-flex align-items-center gap-2">
        <span class="badge text-bg-light border d-none d-md-inline">{{ $u->isAdmin() ? __('All facilities') : ($u->isRhuSupervisor() ? __('RHU Supervisor') . ' · ' : '') . ($u->station->name ?? 'No facility') }}</span>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-right"></i> {{ __('Log out') }}</button></form>
      </div>
    </header>
    <main class="content">
      @if(session('success'))<div class="alert alert-success alert-dismissible fade show no-print" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if($errors->has('toggle'))<div class="alert alert-danger no-print">{{ $errors->first('toggle') }}</div>@endif
      @yield('content')
    </main>
  </div>
</div>
<script src="{{ asset('vendor/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/alaga-accessibility.js') }}" defer></script>
@stack('scripts')
</body>
</html>
