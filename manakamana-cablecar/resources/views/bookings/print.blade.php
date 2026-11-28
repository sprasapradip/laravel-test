@php use App\Support\Money; use App\Support\TicketToken; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Tickets {{ $booking->booking_no }}</title>
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
</head>
<body>
<div class="no-print toolbar">
    <button type="button" class="js-print">🖨 Print</button>
    <a href="{{ route('bookings.show', $booking) }}">← Back</a>
    <span>{{ $booking->tickets->count() }} ticket(s) · 80mm thermal layout</span>
</div>

@foreach ($booking->tickets as $ticket)
<article class="ticket">
    <header>
        <strong>{{ config('cablecar.operator_name') }}</strong>
        <small>{{ config('cablecar.operator_address') }}@if(config('cablecar.operator_pan')) · PAN {{ config('cablecar.operator_pan') }}@endif</small>
    </header>
    <div class="trip">{{ $ticket->trip_type->label() }}</div>
    <div class="category">{{ $ticket->category->name }}</div>
    <img class="qr" src="{{ $qrCodes[$ticket->id] }}" alt="QR code for ticket {{ $ticket->code }}" width="200" height="200">
    <div class="code">{{ TicketToken::payload($ticket->code) }}</div>
    <dl>
        <dt>Valid on</dt><dd><strong>{{ $ticket->travel_date->format('D, j M Y') }}</strong></dd>
        <dt>Fare</dt><dd>{{ Money::format($ticket->amount) }} (incl. VAT)</dd>
        <dt>Booking</dt><dd>{{ $booking->booking_no }} · {{ $loop->iteration }}/{{ $loop->count }}</dd>
        <dt>Issued</dt><dd>{{ $booking->created_at->format('Y-m-d H:i') }} · {{ $booking->seller->name }}</dd>
    </dl>
    <footer>
        One passenger per ticket. Each leg can be used once. Non-transferable.
        @if($ticket->category->requires_id_proof)<br><strong>Carry valid ID for this category.</strong>@endif
        @if(config('cablecar.support_phone'))<br>Help: {{ config('cablecar.support_phone') }}@endif
    </footer>
</article>
@endforeach
<script src="{{ asset('js/common.js') }}?v={{ filemtime(public_path('js/common.js')) }}" defer></script>
</body>
</html>
