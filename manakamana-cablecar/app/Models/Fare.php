<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TripType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $ticket_category_id
 * @property TripType $trip_type
 * @property int $amount paisa
 * @property Carbon $effective_from
 */
class Fare extends Model
{
    protected $fillable = ['ticket_category_id', 'trip_type', 'amount', 'effective_from', 'created_by'];

    protected function casts(): array
    {
        return [
            'trip_type' => TripType::class,
            'amount' => 'integer',
            'effective_from' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'ticket_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
