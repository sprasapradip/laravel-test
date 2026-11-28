@extends('layouts.app')
@section('title', $category->exists ? 'Edit '.$category->name : 'New category')
@section('content')
@php use App\Support\Money; @endphp
<div class="page-head">
    <h1>{{ $category->exists ? 'Edit: '.$category->name : 'New ticket category' }}</h1>
    <a class="btn" href="{{ route('admin.categories.index') }}">← All categories</a>
</div>

<div class="grid-2">
<section class="card">
    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="stack">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <div class="row">
            <label>Code <input type="text" name="code" value="{{ old('code', $category->code) }}" maxlength="30" pattern="[A-Za-z0-9_]+" required></label>
            <label>Sort order <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" min="0" max="9999"></label>
        </div>
        <label>Name <input type="text" name="name" value="{{ old('name', $category->name) }}" maxlength="100" required></label>
        <label>Description <input type="text" name="description" value="{{ old('description', $category->description) }}" maxlength="255"></label>
        <label class="check"><input type="hidden" name="requires_id_proof" value="0"><input type="checkbox" name="requires_id_proof" value="1" @checked(old('requires_id_proof', $category->requires_id_proof))> Requires ID proof (student, senior, SAARC…)</label>
        <label class="check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> Active (available for sale)</label>

        @unless ($category->exists)
            <fieldset>
                <legend>Initial fares (NPR, VAT inclusive) — effective today</legend>
                <div class="row">
                @foreach ($tripTypes as $t)
                    <label>{{ $t->label() }} <input type="number" step="0.01" min="0" name="fares[{{ $t->value }}]" value="{{ old('fares.'.$t->value) }}"></label>
                @endforeach
                </div>
            </fieldset>
        @endunless
        <button class="btn btn-primary" type="submit">Save</button>
    </form>
</section>

@if ($category->exists)
<section class="card">
    <h2>Fare history</h2>
    <p class="muted small">Fares are never edited in place. Schedule a new fare from today or a future date; past fares stay for audit and receipts.</p>
    <form method="POST" action="{{ route('admin.categories.fares.store', $category) }}" class="row">
        @csrf
        <label>Trip
            <select name="trip_type" required>@foreach ($tripTypes as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach</select>
        </label>
        <label>Amount (Rs.) <input type="number" name="amount" step="0.01" min="0" required></label>
        <label>Effective from <input type="date" name="effective_from" min="{{ today()->toDateString() }}" value="{{ today()->addDay()->toDateString() }}" required></label>
        <button class="btn btn-primary" type="submit">Schedule</button>
    </form>
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Trip</th><th class="num">Amount</th><th>From</th><th>By</th><th></th></tr></thead>
        <tbody>
        @foreach ($category->fares as $fare)
            <tr>
                <td>{{ $fare->trip_type->label() }}</td>
                <td class="num">{{ Money::format($fare->amount) }}</td>
                <td>{{ $fare->effective_from->toDateString() }} @if($fare->effective_from->gt(today()))<span class="badge badge-warn">scheduled</span>@endif</td>
                <td>{{ $fare->creator?->name ?? 'system' }}</td>
                <td>
                    @if ($fare->effective_from->gt(today()))
                        <form method="POST" action="{{ route('admin.categories.fares.destroy', [$category, $fare]) }}" class="js-confirm" data-confirm="Remove this scheduled fare?">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">Remove</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</section>
@endif
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/common.js') }}?v={{ filemtime(public_path('js/common.js')) }}" defer></script>
@endpush
