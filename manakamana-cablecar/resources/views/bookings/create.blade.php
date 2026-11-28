@extends('layouts.app')
@section('title', 'New Sale')
@section('content')
<div class="page-head">
    <h1>New ticket sale</h1>
    <span class="muted">Station: {{ (auth()->user()->station ?? \App\Enums\Station::Base)->label() }}</span>
</div>

@if ($categories->isEmpty())
    <div class="alert alert-error">No active ticket categories. Ask an administrator to configure fares.</div>
@else
<form method="POST" action="{{ route('bookings.store') }}" id="sale-form" class="sale-grid"
      data-fares='@json($fareMatrix)' data-vat="{{ config('cablecar.vat_rate') }}">
    @csrf
    <section class="card">
        <h2>Trip</h2>
        <div class="row">
            <label>Travel date
                <input type="date" name="travel_date" value="{{ old('travel_date', today()->toDateString()) }}" min="{{ today()->toDateString() }}" max="{{ today()->addDays((int) config('cablecar.max_advance_days'))->toDateString() }}" required>
            </label>
        </div>
        <fieldset class="segmented">
            <legend>Trip type</legend>
            @foreach ($tripTypes as $value => $label)
                <label><input type="radio" name="trip_type" value="{{ $value }}" @checked(old('trip_type', 'round_trip') === $value) required> {{ $label }}</label>
            @endforeach
        </fieldset>

        <h2>Passengers</h2>
        <table class="table pax-table">
            <thead><tr><th>Category</th><th class="num">Fare</th><th class="num">Qty</th><th class="num">Amount</th></tr></thead>
            <tbody>
            @foreach ($categories as $category)
                <tr data-category="{{ $category->id }}">
                    <td>
                        <strong>{{ $category->name }}</strong>
                        @if ($category->requires_id_proof)<span class="badge badge-warn" title="Verify ID at counter">ID required</span>@endif
                        @if ($category->description)<div class="muted small">{{ $category->description }}</div>@endif
                    </td>
                    <td class="num js-fare">—</td>
                    <td class="num">
                        <div class="stepper">
                            <button type="button" class="btn btn-sm js-dec" aria-label="Decrease {{ $category->name }}">−</button>
                            <input type="number" inputmode="numeric" min="0" max="{{ config('cablecar.max_passengers_per_booking') }}" name="items[{{ $category->id }}]" value="{{ old('items.'.$category->id, 0) }}" class="qty" aria-label="{{ $category->name }} quantity">
                            <button type="button" class="btn btn-sm js-inc" aria-label="Increase {{ $category->name }}">+</button>
                        </div>
                    </td>
                    <td class="num js-line">Rs. 0.00</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <aside class="card sticky">
        <h2>Payment</h2>
        <fieldset class="pay-methods">
            <legend class="sr-only">Payment method</legend>
            @foreach ($paymentMethods as $pm)
                <label><input type="radio" name="payment_method" value="{{ $pm->value }}" data-ref="{{ $pm->requiresReference() ? 1 : 0 }}" @checked(old('payment_method', 'cash') === $pm->value) required> {{ $pm->label() }}</label>
            @endforeach
        </fieldset>
        <label id="ref-field">Transaction ID
            <input type="text" name="payment_reference" value="{{ old('payment_reference') }}" maxlength="100" autocomplete="off">
        </label>

        <details @if(old('customer_name') || old('customer_phone')) open @endif>
            <summary>Customer details (optional)</summary>
            <label>Name <input type="text" name="customer_name" value="{{ old('customer_name') }}" maxlength="120"></label>
            <label>Phone <input type="tel" name="customer_phone" value="{{ old('customer_phone') }}" maxlength="20"></label>
            <label>Country <input type="text" name="customer_country" value="{{ old('customer_country') }}" maxlength="60"></label>
            <label>Notes <textarea name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea></label>
        </details>

        <dl class="totals">
            <dt>Passengers</dt><dd id="t-pax">0</dd>
            <dt>Taxable</dt><dd id="t-taxable">Rs. 0.00</dd>
            <dt>VAT ({{ rtrim(rtrim(number_format((float) config('cablecar.vat_rate'), 2), '0'), '.') }}%)</dt><dd id="t-vat">Rs. 0.00</dd>
            <dt class="grand">Total</dt><dd class="grand" id="t-total">Rs. 0.00</dd>
        </dl>
        <label>Cash received <input type="number" step="0.01" min="0" id="cash-received" inputmode="decimal" placeholder="Optional — shows change"></label>
        <p class="change" id="change" aria-live="polite"></p>

        <p class="muted small">Totals use fares in force today; a different fare scheduled for a future travel date is applied on save.</p>
        <button class="btn btn-primary btn-block btn-lg" type="submit" id="submit-sale" disabled>Confirm &amp; Issue Tickets</button>
    </aside>
</form>
@endif
@endsection
@push('scripts')
<script src="{{ asset('js/booking.js') }}?v={{ filemtime(public_path('js/booking.js')) }}" defer></script>
@endpush
