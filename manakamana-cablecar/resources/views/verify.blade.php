@extends('layouts.app')
@section('title', 'Ticket status')
@section('content')
<div class="auth-card card center">
    <h1>🚡 {{ config('cablecar.operator_name') }}</h1>
    @if (! $valid)
        <div class="result result-bad"><div class="result-icon">✖</div><div class="result-title">Ticket not recognised</div>
        <p>This QR code is not a valid ticket. Please contact the ticket counter.</p></div>
    @else
        <div class="result {{ $ticket->status->isBoardable() ? 'result-ok' : 'result-bad' }}">
            <div class="result-icon">{{ $ticket->status->isBoardable() ? '✔' : '✖' }}</div>
            <div class="result-title">{{ $ticket->status->label() }}</div>
        </div>
        <dl class="kv">
            <dt>Ticket</dt><dd><code>{{ $ticket->code }}</code></dd>
            <dt>Category</dt><dd>{{ $ticket->category->name }}</dd>
            <dt>Trip</dt><dd>{{ $ticket->trip_type->label() }}</dd>
            <dt>Valid on</dt><dd>{{ $ticket->travel_date->format('D, j M Y') }}</dd>
            @if($ticket->up_used_at)<dt>Uphill used</dt><dd>{{ $ticket->up_used_at->format('Y-m-d H:i') }}</dd>@endif
            @if($ticket->down_used_at)<dt>Downhill used</dt><dd>{{ $ticket->down_used_at->format('Y-m-d H:i') }}</dd>@endif
        </dl>
        <p class="muted small">Show this ticket at the boarding gate. This page does not use up your ticket.</p>
    @endif
</div>
@endsection
