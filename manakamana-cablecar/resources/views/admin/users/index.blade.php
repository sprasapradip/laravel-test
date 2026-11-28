@extends('layouts.app')
@section('title', 'Users')
@section('content')
<div class="page-head">
    <h1>Staff accounts</h1>
    <a class="btn btn-primary" href="{{ route('admin.users.create') }}">+ New user</a>
</div>
<section class="card">
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Station</th><th>Last login</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach ($users as $u)
        <tr>
            <td>{{ $u->name }}</td>
            <td><code>{{ $u->username }}</code></td>
            <td>{{ $u->role->label() }}</td>
            <td>{{ $u->station?->label() ?? '—' }}</td>
            <td>{{ $u->last_login_at?->format('Y-m-d H:i') ?? 'never' }}</td>
            <td>@include('partials.badge', ['status' => $u->is_active ? 'active' : 'cancelled'])</td>
            <td><a class="btn btn-sm" href="{{ route('admin.users.edit', $u) }}">Edit</a></td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
{{ $users->links('partials.pagination') }}
</section>
@endsection
