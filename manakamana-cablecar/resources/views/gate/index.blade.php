@extends('layouts.app')
@section('title', 'Gate Scanner')
@section('content')
<div class="page-head">
    <h1>Boarding gate</h1>
    @if ($lockedStation)
        <span class="badge badge-active">{{ $lockedStation->label() }} · {{ $lockedStation->boardingDirection()->label() }}</span>
    @endif
</div>

<div class="gate-grid" id="gate" data-scan-url="{{ route('gate.scan') }}">
    <section class="card">
        @unless ($lockedStation)
            <label>Station
                <select id="station">
                    @foreach ($stations as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
            </label>
        @endunless

        <form id="scan-form" autocomplete="off">
            <label>Scan or type ticket code
                <input type="text" id="payload" inputmode="text" autocapitalize="characters" spellcheck="false" placeholder="MCC1-XXXXXXXXXX-XXXXXXXXXX" autofocus required>
            </label>
            <div class="row">
                <button class="btn btn-primary" type="submit">Validate</button>
                <button class="btn" type="button" id="camera-toggle">📷 Use camera</button>
            </div>
            <p class="muted small">USB/Bluetooth barcode scanners work as a keyboard: just scan with this field focused.</p>
        </form>
        <div id="reader" class="reader" hidden></div>
    </section>

    <section id="result" class="card result result-idle" aria-live="assertive" aria-atomic="true">
        <div class="result-icon" aria-hidden="true">⏳</div>
        <div class="result-title">Ready to scan</div>
        <div class="result-detail muted"></div>
    </section>
</div>

<section class="card">
    <h2>My recent scans</h2>
    <div class="table-wrap">
    <table class="table" id="recent">
        <thead><tr><th>Time</th><th>Ticket</th><th>Category</th><th>Direction</th><th>Result</th></tr></thead>
        <tbody>
        @foreach ($recent as $s)
            <tr>
                <td>{{ $s->created_at->format('H:i:s') }}</td>
                <td><code>{{ $s->ticket?->code ?? '—' }}</code></td>
                <td>{{ $s->ticket?->category?->name ?? '—' }}</td>
                <td>{{ $s->direction->label() }}</td>
                <td><span class="badge badge-{{ $s->result->isAccepted() ? 'paid' : 'cancelled' }}">{{ $s->result->message() }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('vendor/html5-qrcode/html5-qrcode.min.js') }}" defer></script>
<script src="{{ asset('js/gate.js') }}?v={{ filemtime(public_path('js/gate.js')) }}" defer></script>
@endpush
