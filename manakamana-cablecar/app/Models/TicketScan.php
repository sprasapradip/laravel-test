<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Direction;
use App\Enums\ScanResult;
use App\Enums\Station;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketScan extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'ticket_id', 'scanned_payload', 'station', 'direction', 'result', 'scanned_by', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'station' => Station::class,
            'direction' => Direction::class,
            'result' => ScanResult::class,
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }
}
