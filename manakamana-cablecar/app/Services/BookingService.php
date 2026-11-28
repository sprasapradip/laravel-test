<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\Station;
use App\Enums\TicketStatus;
use App\Enums\TripType;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Support\Money;
use App\Support\TicketToken;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class BookingService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Sell tickets at the counter.
     *
     * @param array{
     *     travel_date:string, trip_type:string, payment_method:string, payment_reference?:?string,
     *     customer_name?:?string, customer_phone?:?string, customer_country?:?string, notes?:?string,
     *     items: array<int|string, int|string>
     * } $data items = [ticket_category_id => quantity]
     */
    public function create(User $seller, array $data): Booking
    {
        $station = $seller->station ?? Station::Base;
        $tripType = TripType::from($data['trip_type']);
        $payment = PaymentMethod::from($data['payment_method']);
        $travelDate = CarbonImmutable::parse($data['travel_date'])->startOfDay();

        $quantities = collect($data['items'])
            ->map(fn ($q) => (int) $q)
            ->filter(fn (int $q) => $q > 0);

        if ($quantities->isEmpty()) {
            throw new BookingException('Add at least one passenger.');
        }

        $passengers = $quantities->sum();
        if ($passengers > config('cablecar.max_passengers_per_booking')) {
            throw new BookingException('Too many passengers in one booking.');
        }

        if ($payment->requiresReference() && blank($data['payment_reference'] ?? null)) {
            throw new BookingException('Payment reference / transaction ID is required for '.$payment->label().'.');
        }

        $categories = TicketCategory::query()->active()->whereIn('id', $quantities->keys())->get()->keyBy('id');
        if ($categories->count() !== $quantities->count()) {
            throw new BookingException('One or more ticket categories are invalid or inactive.');
        }

        // Resolve fares up-front (outside the write transaction).
        $lines = $quantities->map(function (int $qty, int|string $categoryId) use ($categories, $tripType, $travelDate) {
            $category = $categories[(int) $categoryId];
            $fare = $category->fareFor($tripType, $travelDate);
            if ($fare === null) {
                throw new BookingException("No {$tripType->label()} fare configured for {$category->name}.");
            }

            return ['category' => $category, 'fare' => $fare, 'qty' => $qty, 'line' => $fare->amount * $qty];
        })->values();

        $total = (int) $lines->sum('line');
        $vatRate = (float) config('cablecar.vat_rate');
        [$taxable, $vat] = Money::splitInclusiveVat($total, $vatRate);

        $booking = DB::transaction(function () use ($seller, $station, $tripType, $payment, $travelDate, $data, $lines, $passengers, $total, $taxable, $vat, $vatRate) {
            $booking = Booking::create([
                'uuid' => (string) Str::uuid(),
                'booking_no' => $this->nextBookingNumber(),
                'sold_by' => $seller->id,
                'sold_at_station' => $station,
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'customer_country' => $data['customer_country'] ?? null,
                'travel_date' => $travelDate->toDateString(),
                'trip_type' => $tripType,
                'passenger_count' => $passengers,
                'payment_method' => $payment,
                'payment_reference' => $data['payment_reference'] ?? null,
                'total_amount' => $total,
                'taxable_amount' => $taxable,
                'vat_amount' => $vat,
                'vat_rate' => $vatRate,
                'status' => BookingStatus::Paid,
                'notes' => $data['notes'] ?? null,
            ]);

            $now = now();
            foreach ($lines as $line) {
                $item = $booking->items()->create([
                    'ticket_category_id' => $line['category']->id,
                    'fare_id' => $line['fare']->id,
                    'category_name' => $line['category']->name,
                    'quantity' => $line['qty'],
                    'unit_amount' => $line['fare']->amount,
                    'line_amount' => $line['line'],
                ]);

                $rows = [];
                for ($i = 0; $i < $line['qty']; $i++) {
                    $rows[] = [
                        'code' => TicketToken::generateCode(),
                        'booking_id' => $booking->id,
                        'booking_item_id' => $item->id,
                        'ticket_category_id' => $line['category']->id,
                        'trip_type' => $tripType->value,
                        'travel_date' => $travelDate->toDateString(),
                        'amount' => $line['fare']->amount,
                        'status' => TicketStatus::Active->value,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                $this->insertTickets($rows);
            }

            return $booking;
        });

        $this->audit->log('booking.created', $booking, [
            'booking_no' => $booking->booking_no,
            'passengers' => $passengers,
            'total' => $total,
            'payment' => $payment->value,
        ], $seller->id);

        Log::channel(config('logging.default'))->info('Booking created', ['booking_no' => $booking->booking_no, 'by' => $seller->id]);

        return $booking->load(['items', 'tickets.category', 'seller']);
    }

    /** Cancel an entire booking. Not allowed once any ticket has been used. */
    public function cancel(Booking $booking, User $by, string $reason): Booking
    {
        DB::transaction(function () use ($booking, $by, $reason): void {
            /** @var Booking $locked */
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw new BookingException('Booking is already cancelled.');
            }

            $used = Ticket::query()->where('booking_id', $locked->id)->lockForUpdate()
                ->where(fn ($q) => $q->whereNotNull('up_used_at')->orWhereNotNull('down_used_at'))
                ->exists();

            if ($used) {
                throw new BookingException('Cannot cancel: one or more tickets have already been used.');
            }

            $locked->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $by->id,
                'cancel_reason' => $reason,
            ]);

            Ticket::query()->where('booking_id', $locked->id)->update(['status' => TicketStatus::Cancelled->value]);
        });

        $this->audit->log('booking.cancelled', $booking, ['booking_no' => $booking->booking_no, 'reason' => $reason], $by->id);

        return $booking->refresh();
    }

    /** Gap-free daily sequence: MCC-YYMMDD-00001. */
    private function nextBookingNumber(): string
    {
        $date = now()->toDateString();

        DB::table('booking_sequences')->insertOrIgnore(['sequence_date' => $date, 'last_number' => 0]);

        $row = DB::table('booking_sequences')->where('sequence_date', $date)->lockForUpdate()->first();
        $next = ((int) $row->last_number) + 1;
        DB::table('booking_sequences')->where('sequence_date', $date)->update(['last_number' => $next]);

        return sprintf('MCC-%s-%05d', now()->format('ymd'), $next);
    }

    /** @param list<array<string, mixed>> $rows */
    private function insertTickets(array $rows): void
    {
        // 50-bit codes make collisions astronomically unlikely; retry once per chunk just in case.
        foreach (array_chunk($rows, 200) as $chunk) {
            try {
                Ticket::query()->insert($chunk);
            } catch (QueryException $e) {
                if (! str_contains(strtolower($e->getMessage()), 'unique')) {
                    throw $e;
                }
                foreach ($chunk as &$row) {
                    $row['code'] = TicketToken::generateCode();
                }
                unset($row);
                Ticket::query()->insert($chunk);
            }
        }
    }
}
