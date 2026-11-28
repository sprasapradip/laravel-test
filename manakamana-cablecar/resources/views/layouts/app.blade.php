<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') · {{ config('cablecar.operator_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
@auth
<header class="topbar">
    <a class="brand" href="{{ route('dashboard') }}">
        <span class="brand-mark" aria-hidden="true">🚡</span>
        <span>{{ config('cablecar.operator_name') }}</span>
    </a>
    <nav class="nav" aria-label="Main">
        <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Dashboard</a>
        @can('sell-tickets')
            <a href="{{ route('bookings.create') }}" @class(['active' => request()->routeIs('bookings.create')])>New Sale</a>
            <a href="{{ route('bookings.index') }}" @class(['active' => request()->routeIs('bookings.index', 'bookings.show')])>Bookings</a>
        @endcan
        @can('scan-tickets')
            <a href="{{ route('gate.index') }}" @class(['active' => request()->routeIs('gate.*')])>Gate</a>
        @endcan
        @can('view-reports')
            <a href="{{ route('reports.index') }}" @class(['active' => request()->routeIs('reports.*')])>Reports</a>
        @endcan
        @can('manage-settings')
            <a href="{{ route('admin.categories.index') }}" @class(['active' => request()->routeIs('admin.categories.*')])>Fares</a>
            <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*')])>Users</a>
            <a href="{{ route('admin.audit') }}" @class(['active' => request()->routeIs('admin.audit')])>Audit</a>
        @endcan
    </nav>
    <div class="userbox">
        <span class="muted">{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}@if(auth()->user()->station) · {{ auth()->user()->station->label() }}@endif</span>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-ghost" type="submit">Log out</button></form>
    </div>
</header>
@endauth

<main id="main" class="container">
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
