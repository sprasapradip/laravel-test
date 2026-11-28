<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\Station;
use App\Enums\TripType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property string $booking_no
 * @property int $sold_by
 * @property Station $sold_at_station
 * @property Carbon $travel_date
 * @property TripType $trip_type
 * @property int $passenger_count
 * @property PaymentMethod $payment_method
 * @property int $total_amount
 * @property int $taxable_amount
 * @property int $vat_amount
 * @property BookingStatus $status
 * @property ?Carbon $cancelled_at
 */
class Booking extends Model
{
    protected $fillable = [
        'uuid', 'booking_no', 'sold_by', 'sold_at_station', 'customer_name', 'customer_phone',
        'customer_country', 'travel_date', 'trip_type', 'passenger_count', 'payment_method',
        'payment_reference', 'total_amount', 'taxable_amount', 'vat_amount', 'vat_rate', 'status',
        'cancelled_at', 'cancelled_by', 'cancel_reason', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'travel_date' => 'date',
            'trip_type' => TripType::class,
            'payment_method' => PaymentMethod::class,
            'sold_at_station' => Station::class,
            'status' => BookingStatus::class,
            'passenger_count' => 'integer',
            'total_amount' => 'integer',
            'taxable_amount' => 'integer',
            'vat_amount' => 'integer',
            'vat_rate' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sold_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function isCancelled(): bool
    {
        return $this->status === BookingStatus::Cancelled;
    }

    public function hasUsedTickets(): bool
    {
        return $this->tickets()
            ->where(fn (Builder $q) => $q->whereNotNull('up_used_at')->orWhereNotNull('down_used_at'))
            ->exists();
    }

    /** @param Builder<Booking> $query */
    public function scopePaid(Builder $query): void
    {
        $query->where('status', BookingStatus::Paid->value);
    }
}
