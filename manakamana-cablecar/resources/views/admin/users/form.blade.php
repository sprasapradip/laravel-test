@extends('layouts.app')
@section('title', $user->exists ? 'Edit user' : 'New user')
@section('content')
<div class="page-head">
    <h1>{{ $user->exists ? 'Edit: '.$user->username : 'New staff account' }}</h1>
    <a class="btn" href="{{ route('admin.users.index') }}">← All users</a>
</div>
<section class="card narrow">
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="stack" autocomplete="off">
    @csrf
    @if ($user->exists) @method('PUT') @endif
    <label>Full name <input type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required></label>
    <div class="row">
        <label>Username <input type="text" name="username" value="{{ old('username', $user->username) }}" minlength="3" maxlength="50" pattern="[a-zA-Z0-9._\-]+" autocapitalize="none" required></label>
        <label>Phone <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="20"></label>
    </div>
    <label>Email (optional) <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255"></label>
    <div class="row">
        <label>Role
            <select name="role" required>
                @foreach ($roles as $value => $label)<option value="{{ $value }}" @selected(old('role', $user->role?->value) === $value)>{{ $label }}</option>@endforeach
            </select>
        </label>
        <label>Station
            <select name="station">
                <option value="">— none —</option>
                @foreach ($stations as $value => $label)<option value="{{ $value }}" @selected(old('station', $user->station?->value) === $value)>{{ $label }}</option>@endforeach
            </select>
        </label>
    </div>
    <label class="check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Active</label>
    <fieldset>
        <legend>{{ $user->exists ? 'Reset password (leave blank to keep)' : 'Password' }}</legend>
        <div class="row">
            <label>Password <input type="password" name="password" autocomplete="new-password" @unless($user->exists) required @endunless></label>
            <label>Confirm <input type="password" name="password_confirmation" autocomplete="new-password"></label>
        </div>
    </fieldset>
    <button class="btn btn-primary" type="submit">Save</button>
</form>
</section>
@endsection
