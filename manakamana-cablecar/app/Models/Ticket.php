<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Direction;
use App\Enums\TicketStatus;
use App\Enums\TripType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property int $booking_id
 * @property TripType $trip_type
 * @property Carbon $travel_date
 * @property int $amount
 * @property TicketStatus $status
 * @property ?Carbon $up_used_at
 * @property ?Carbon $down_used_at
 */
class Ticket extends Model
{
    protected $fillable = [
        'code', 'booking_id', 'booking_item_id', 'ticket_category_id', 'trip_type', 'travel_date',
        'amount', 'status', 'up_used_at', 'up_scanned_by', 'down_used_at', 'down_scanned_by',
    ];

    protected function casts(): array
    {
        return [
            'trip_type' => TripType::class,
            'status' => TicketStatus::class,
            'travel_date' => 'date',
            'amount' => 'integer',
            'up_used_at' => 'datetime',
            'down_used_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'ticket_category_id');
    }

    public function scans(): HasMany
    {
        return $this->hasMany(TicketScan::class);
    }

    public function isUsedFor(Direction $direction): bool
    {
        return $direction === Direction::Up ? $this->up_used_at !== null : $this->down_used_at !== null;
    }

    /** Recalculate the aggregate status from the per-leg usage timestamps. */
    public function recalculateStatus(): void
    {
        if ($this->status === TicketStatus::Cancelled) {
            return;
        }

        $usedLegs = collect($this->trip_type->directions())->filter(fn (Direction $d) => $this->isUsedFor($d))->count();
        $totalLegs = count($this->trip_type->directions());

        $this->status = match (true) {
            $usedLegs === 0 => TicketStatus::Active,
            $usedLegs < $totalLegs => TicketStatus::PartiallyUsed,
            default => TicketStatus::Used,
        };
    }
}
