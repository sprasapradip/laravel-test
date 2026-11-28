@extends('layouts.app')
@section('title', $booking->booking_no)
@section('content')
@php use App\Support\Money; @endphp
<div class="page-head">
    <h1>{{ $booking->booking_no }} @include('partials.badge', ['status' => $booking->status])</h1>
    <div class="actions">
        @unless ($booking->isCancelled())
            <a class="btn btn-primary" href="{{ route('bookings.print', $booking) }}" target="_blank" rel="noopener">🖨 Print tickets</a>
        @endunless
        <a class="btn" href="{{ route('bookings.create') }}">+ New Sale</a>
    </div>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Details</h2>
        <dl class="kv">
            <dt>Sold</dt><dd>{{ $booking->created_at->format('Y-m-d H:i') }} by {{ $booking->seller->name }} at {{ $booking->sold_at_station->label() }}</dd>
            <dt>Travel date</dt><dd>{{ $booking->travel_date->format('l, j F Y') }}</dd>
            <dt>Trip</dt><dd>{{ $booking->trip_type->label() }}</dd>
            <dt>Payment</dt><dd>{{ $booking->payment_method->label() }}@if($booking->payment_reference) · <code>{{ $booking->payment_reference }}</code>@endif</dd>
            @if($booking->customer_name || $booking->customer_phone)
                <dt>Customer</dt><dd>{{ $booking->customer_name }} {{ $booking->customer_phone }} {{ $booking->customer_country }}</dd>
            @endif
            @if($booking->notes)<dt>Notes</dt><dd>{{ $booking->notes }}</dd>@endif
            @if($booking->isCancelled())
                <dt>Cancelled</dt><dd>{{ $booking->cancelled_at->format('Y-m-d H:i') }} by {{ $booking->canceller?->name }} — {{ $booking->cancel_reason }}</dd>
            @endif
        </dl>
    </section>
    <section class="card">
        <h2>Amount</h2>
        <table class="table">
            <thead><tr><th>Category</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Amount</th></tr></thead>
            <tbody>
            @foreach ($booking->items as $item)
                <tr><td>{{ $item->category_name }}</td><td class="num">{{ $item->quantity }}</td><td class="num">{{ Money::format($item->unit_amount) }}</td><td class="num">{{ Money::format($item->line_amount) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="3">Taxable</td><td class="num">{{ Money::format($booking->taxable_amount) }}</td></tr>
                <tr><td colspan="3">VAT {{ (float) $booking->vat_rate }}%</td><td class="num">{{ Money::format($booking->vat_amount) }}</td></tr>
                <tr class="grand"><td colspan="3">Total</td><td class="num">{{ Money::format($booking->total_amount) }}</td></tr>
            </tfoot>
        </table>
    </section>
</div>

<section class="card">
    <h2>Tickets ({{ $booking->tickets->count() }})</h2>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Code</th><th>Category</th><th>Status</th><th>Up boarded</th><th>Down boarded</th></tr></thead>
        <tbody>
        @foreach ($booking->tickets as $t)
            <tr>
                <td><code>{{ $t->code }}</code></td>
                <td>{{ $t->category->name }}</td>
                <td>@include('partials.badge', ['status' => $t->status])</td>
                <td>{{ $t->up_used_at?->format('H:i') ?? ($t->trip_type->allows(\App\Enums\Direction::Up) ? '—' : 'n/a') }}</td>
                <td>{{ $t->down_used_at?->format('H:i') ?? ($t->trip_type->allows(\App\Enums\Direction::Down) ? '—' : 'n/a') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</section>

@can('cancel', $booking)
<section class="card danger-zone">
    <h2>Cancel booking</h2>
    <p class="muted">Only possible while no ticket has been used. The full amount must be refunded to the customer.</p>
    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="row js-confirm" data-confirm="Cancel booking {{ $booking->booking_no }}? This cannot be undone.">
        @csrf
        <label class="grow">Reason <input type="text" name="reason" minlength="5" maxlength="255" required></label>
        <button class="btn btn-danger" type="submit">Cancel booking</button>
    </form>
</section>
@endcan
@endsection
@push('scripts')
<script src="{{ asset('js/common.js') }}?v={{ filemtime(public_path('js/common.js')) }}" defer></script>
@endpush
