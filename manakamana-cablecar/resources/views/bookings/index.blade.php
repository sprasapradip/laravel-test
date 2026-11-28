@extends('layouts.app')
@section('title', 'Bookings')
@section('content')
<div class="page-head">
    <h1>Bookings</h1>
    <a class="btn btn-primary" href="{{ route('bookings.create') }}">+ New Sale</a>
</div>
<form method="GET" class="filters card" role="search">
    <label>Search <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Booking no, phone, txn ID"></label>
    <label>Sale date <input type="date" name="date" value="{{ $filters['date'] ?? '' }}"></label>
    <label>Status
        <select name="status">
            <option value="">All</option>
            <option value="paid" @selected(($filters['status'] ?? '') === 'paid')>Paid</option>
            <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Cancelled</option>
        </select>
    </label>
    <button class="btn" type="submit">Filter</button>
</form>
<section class="card">
    @include('bookings._table', ['bookings' => $bookings])
    {{ $bookings->links('partials.pagination') }}
</section>
@endsection
