@extends('layouts.app')
@section('title', 'Ticket categories & fares')
@section('content')
@php use App\Support\Money; @endphp
<div class="page-head">
    <h1>Ticket categories &amp; fares</h1>
    <a class="btn btn-primary" href="{{ route('admin.categories.create') }}">+ New category</a>
</div>
<section class="card">
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Order</th><th>Code</th><th>Name</th>@foreach ($tripTypes as $t)<th class="num">{{ $t->label() }}</th>@endforeach<th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($categories as $c)
        <tr>
            <td>{{ $c->sort_order }}</td>
            <td><code>{{ $c->code }}</code></td>
            <td>{{ $c->name }} @if($c->requires_id_proof)<span class="badge badge-warn">ID</span>@endif</td>
            @foreach ($tripTypes as $t)
                @php $fare = $c->fares->filter(fn ($f) => $f->trip_type === $t && $f->effective_from->lte(today()))->sortByDesc('effective_from')->first(); @endphp
                <td class="num">{{ $fare ? Money::format($fare->amount) : '—' }}</td>
            @endforeach
            <td>@include('partials.badge', ['status' => $c->is_active ? 'active' : 'cancelled'])</td>
            <td><a class="btn btn-sm" href="{{ route('admin.categories.edit', $c) }}">Edit</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="muted center">No categories yet.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
</section>
@endsection
