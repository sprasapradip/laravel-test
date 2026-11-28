@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php use App\Support\Money; @endphp
<div class="page-head">
    <h1>Today · {{ now()->format('l, j F Y') }}</h1>
    <div class="actions">
        @can('sell-tickets')<a class="btn btn-primary" href="{{ route('bookings.create') }}">+ New Sale</a>@endcan
        @can('scan-tickets')<a class="btn" href="{{ route('gate.index') }}">Open Gate Scanner</a>@endcan
    </div>
</div>

<div class="stats">
    @if ($summary)
        <div class="stat"><span class="stat-label">{{ auth()->user()->isSupervisor() ? 'Total sales' : 'My sales' }}</span><span class="stat-value">{{ Money::format((int) $summary['totals']->total) }}</span></div>
        <div class="stat"><span class="stat-label">Bookings</span><span class="stat-value">{{ number_format((int) $summary['totals']->bookings) }}</span></div>
        <div class="stat"><span class="stat-label">Passengers sold</span><span class="stat-value">{{ number_format((int) $summary['totals']->passengers) }}</span></div>
    @endif
    <div class="stat"><span class="stat-label">Boarded uphill</span><span class="stat-value">{{ number_format((int) ($boarded['up'] ?? 0)) }}</span></div>
    <div class="stat"><span class="stat-label">Boarded downhill</span><span class="stat-value">{{ number_format((int) ($boarded['down'] ?? 0)) }}</span></div>
</div>

@if ($summary && $summary['by_payment']->isNotEmpty())
<section class="card">
    <h2>Collections by payment method</h2>
    <table class="table">
        <thead><tr><th>Method</th><th class="num">Bookings</th><th class="num">Passengers</th><th class="num">Amount</th></tr></thead>
        <tbody>
        @foreach ($summary['by_payment'] as $row)
            <tr><td>{{ \App\Enums\PaymentMethod::from($row->payment_method)->label() }}</td><td class="num">{{ $row->bookings }}</td><td class="num">{{ $row->passengers }}</td><td class="num">{{ Money::format((int) $row->total) }}</td></tr>
        @endforeach
        </tbody>
    </table>
</section>
@endif

@if ($recent->isNotEmpty())
<section class="card">
    <h2>Recent bookings</h2>
    @include('bookings._table', ['bookings' => $recent])
</section>
@endif
@endsection
