@extends('layouts.app')
@section('title', 'Reports')
@section('content')
@php use App\Support\Money; use App\Enums\PaymentMethod; use App\Enums\TripType; use App\Enums\Station; use App\Enums\Direction; use App\Enums\ScanResult; @endphp
<div class="page-head">
    <h1>Sales &amp; boarding report</h1>
    <a class="btn" href="{{ route('reports.export', request()->only('from', 'to', 'seller')) }}">⬇ Export CSV</a>
</div>
<form method="GET" class="filters card">
    <label>From <input type="date" name="from" value="{{ $from->toDateString() }}"></label>
    <label>To <input type="date" name="to" value="{{ $to->toDateString() }}"></label>
    <label>Seller
        <select name="seller"><option value="">All staff</option>@foreach ($sellers as $s)<option value="{{ $s->id }}" @selected($sellerId === $s->id)>{{ $s->name }}</option>@endforeach</select>
    </label>
    <button class="btn" type="submit">Apply</button>
</form>

@php $t = $report['totals']; @endphp
<div class="stats">
    <div class="stat"><span class="stat-label">Net sales</span><span class="stat-value">{{ Money::format((int) $t->total) }}</span></div>
    <div class="stat"><span class="stat-label">Taxable</span><span class="stat-value">{{ Money::format((int) $t->taxable) }}</span></div>
    <div class="stat"><span class="stat-label">VAT</span><span class="stat-value">{{ Money::format((int) $t->vat) }}</span></div>
    <div class="stat"><span class="stat-label">Bookings / Pax</span><span class="stat-value">{{ number_format((int) $t->bookings) }} / {{ number_format((int) $t->passengers) }}</span></div>
    <div class="stat"><span class="stat-label">Cancelled</span><span class="stat-value">{{ (int) $report['cancelled']->bookings }} · {{ Money::format((int) $report['cancelled']->total) }}</span></div>
</div>

<div class="grid-2">
<section class="card">
    <h2>By payment method</h2>
    <table class="table"><thead><tr><th>Method</th><th class="num">Bookings</th><th class="num">Pax</th><th class="num">Amount</th></tr></thead><tbody>
    @forelse ($report['by_payment'] as $r)
        <tr><td>{{ PaymentMethod::from($r->payment_method)->label() }}</td><td class="num">{{ $r->bookings }}</td><td class="num">{{ $r->passengers }}</td><td class="num">{{ Money::format((int) $r->total) }}</td></tr>
    @empty <tr><td colspan="4" class="muted center">No sales.</td></tr> @endforelse
    </tbody></table>
</section>
<section class="card">
    <h2>By category</h2>
    <table class="table"><thead><tr><th>Category</th><th>Trip</th><th class="num">Qty</th><th class="num">Amount</th></tr></thead><tbody>
    @forelse ($report['by_category'] as $r)
        <tr><td>{{ $r->category_name }}</td><td>{{ TripType::from($r->trip_type)->label() }}</td><td class="num">{{ $r->quantity }}</td><td class="num">{{ Money::format((int) $r->total) }}</td></tr>
    @empty <tr><td colspan="4" class="muted center">No sales.</td></tr> @endforelse
    </tbody></table>
</section>
<section class="card">
    <h2>Cash-up by staff</h2>
    <table class="table"><thead><tr><th>Staff</th><th>Method</th><th class="num">Bookings</th><th class="num">Amount</th></tr></thead><tbody>
    @forelse ($report['by_seller'] as $r)
        <tr><td>{{ $r->name }}</td><td>{{ PaymentMethod::from($r->payment_method)->label() }}</td><td class="num">{{ $r->bookings }}</td><td class="num">{{ Money::format((int) $r->total) }}</td></tr>
    @empty <tr><td colspan="4" class="muted center">No sales.</td></tr> @endforelse
    </tbody></table>
</section>
<section class="card">
    <h2>Gate scans</h2>
    <table class="table"><thead><tr><th>Station</th><th>Direction</th><th>Result</th><th class="num">Scans</th></tr></thead><tbody>
    @forelse ($report['scans'] as $r)
        <tr><td>{{ Station::from($r->station)->label() }}</td><td>{{ Direction::from($r->direction)->label() }}</td><td>{{ ScanResult::from($r->result)->message() }}</td><td class="num">{{ $r->scans }}</td></tr>
    @empty <tr><td colspan="4" class="muted center">No scans.</td></tr> @endforelse
    </tbody></table>
</section>
</div>

@if ($report['by_day']->count() > 1)
<section class="card">
    <h2>Daily</h2>
    <table class="table"><thead><tr><th>Day</th><th class="num">Bookings</th><th class="num">Pax</th><th class="num">Amount</th></tr></thead><tbody>
    @foreach ($report['by_day'] as $r)
        <tr><td>{{ $r->day }}</td><td class="num">{{ $r->bookings }}</td><td class="num">{{ $r->passengers }}</td><td class="num">{{ Money::format((int) $r->total) }}</td></tr>
    @endforeach
    </tbody></table>
</section>
@endif
@endsection
