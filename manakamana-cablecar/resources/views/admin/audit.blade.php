@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
<div class="page-head"><h1>Audit log</h1></div>
<form method="GET" class="filters card">
    <label>Action starts with <input type="search" name="action" value="{{ $filters['action'] ?? '' }}" placeholder="booking., auth., fare."></label>
    <button class="btn" type="submit">Filter</button>
</form>
<section class="card">
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Subject</th><th>Details</th><th>IP</th></tr></thead>
    <tbody>
    @foreach ($logs as $log)
        <tr>
            <td>{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
            <td>{{ $log->user?->username ?? '—' }}</td>
            <td><code>{{ $log->action }}</code></td>
            <td>{{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '—' }}</td>
            <td class="small"><code>{{ $log->properties ? json_encode($log->properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '' }}</code></td>
            <td>{{ $log->ip_address }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
{{ $logs->links('partials.pagination') }}
</section>
@endsection
