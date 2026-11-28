@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="auth-card card">
    <h1>🚡 {{ config('cablecar.operator_name') }}</h1>
    <p class="muted">Staff ticketing system — sign in to continue.</p>
    <form method="POST" action="{{ route('login.store') }}" class="stack">
        @csrf
        <label>Username
            <input type="text" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
        <button class="btn btn-primary btn-block" type="submit">Sign in</button>
    </form>
</div>
@endsection
