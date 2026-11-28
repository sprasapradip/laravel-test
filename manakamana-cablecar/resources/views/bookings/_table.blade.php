@php use App\Support\Money; @endphp
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Booking</th><th>Sold</th><th>Travel</th><th>Trip</th><th class="num">Pax</th><th>Payment</th><th class="num">Total</th><th>Status</th>@if(auth()->user()->isSupervisor())<th>Seller</th>@endif</tr></thead>
    <tbody>
    @forelse ($bookings as $b)
        <tr>
            <td><a href="{{ route('bookings.show', $b) }}">{{ $b->booking_no }}</a></td>
            <td>{{ $b->created_at->format('M j, H:i') }}</td>
            <td>{{ $b->travel_date->format('M j') }}</td>
            <td>{{ $b->trip_type->label() }}</td>
            <td class="num">{{ $b->passenger_count }}</td>
            <td>{{ $b->payment_method->label() }}</td>
            <td class="num">{{ Money::format($b->total_amount) }}</td>
            <td>@include('partials.badge', ['status' => $b->status])</td>
            @if(auth()->user()->isSupervisor())<td>{{ $b->seller?->name }}</td>@endif
        </tr>
    @empty
        <tr><td colspan="9" class="muted center">No bookings found.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
