<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\TripType;
use App\Exceptions\BookingException;
use App\Http\Requests\CancelBookingRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\TicketCategory;
use App\Services\BookingService;
use App\Services\QrCodeRenderer;
use App\Support\TicketToken;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Booking::class);
        $user = $request->user();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:paid,cancelled'],
        ]);

        $bookings = Booking::query()
            ->with('seller:id,name')
            ->when(! $user->isSupervisor(), fn ($q) => $q->where('sold_by', $user->id))
            ->when($filters['q'] ?? null, function ($q, string $term) {
                $q->where(fn ($w) => $w->where('booking_no', 'like', "%{$term}%")
                    ->orWhere('customer_phone', 'like', "{$term}%")
                    ->orWhere('payment_reference', $term));
            })
            ->when($filters['date'] ?? null, fn ($q, string $d) => $q->whereDate('created_at', $d))
            ->when($filters['status'] ?? null, fn ($q, string $s) => $q->where('status', $s))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('bookings.index', compact('bookings', 'filters'));
    }

    public function create(): View
    {
        $this->authorize('create', Booking::class);

        $today = CarbonImmutable::today();
        $categories = TicketCategory::query()->active()->ordered()->with('fares')->get();

        // Fare matrix for the client-side live total: [category_id][trip_type] = paisa (in force today).
        $fareMatrix = $categories->mapWithKeys(fn (TicketCategory $c) => [
            $c->id => collect(TripType::cases())->mapWithKeys(fn (TripType $t) => [
                $t->value => $c->fares
                    ->filter(fn ($f) => $f->trip_type === $t && $f->effective_from->lte($today))
                    ->sortByDesc('effective_from')->first()?->amount,
            ]),
        ]);

        return view('bookings.create', [
            'categories' => $categories,
            'fareMatrix' => $fareMatrix,
            'tripTypes' => TripType::options(),
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        try {
            $booking = $this->bookings->create($request->user(), $request->validated());
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)->with('status', "Booking {$booking->booking_no} created.");
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);
        $booking->load(['items', 'tickets.category', 'seller', 'canceller']);

        return view('bookings.show', compact('booking'));
    }

    public function print(Booking $booking, QrCodeRenderer $qr): View
    {
        $this->authorize('view', $booking);
        abort_if($booking->status === BookingStatus::Cancelled, 410, 'This booking was cancelled.');

        $booking->load(['tickets.category', 'seller']);

        $qrCodes = $booking->tickets->mapWithKeys(fn ($t) => [
            $t->id => $qr->svgDataUri(route('verify', TicketToken::payload($t->code))),
        ]);

        return view('bookings.print', compact('booking', 'qrCodes'));
    }

    public function cancel(CancelBookingRequest $request, Booking $booking): RedirectResponse
    {
        try {
            $this->bookings->cancel($booking, $request->user(), $request->string('reason')->value());
        } catch (BookingException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)->with('status', 'Booking cancelled.');
    }
}
