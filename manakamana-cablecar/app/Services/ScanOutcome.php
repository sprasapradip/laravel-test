<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Direction;
use App\Enums\ScanResult;
use App\Models\Ticket;

final readonly class ScanOutcome
{
    public function __construct(
        public ScanResult $result,
        public Direction $direction,
        public ?Ticket $ticket = null,
        public ?string $detail = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $ticket = $this->ticket;

        return [
            'ok' => $this->result->isAccepted(),
            'result' => $this->result->value,
            'message' => $this->result->message(),
            'detail' => $this->detail,
            'direction' => $this->direction->label(),
            'scanned_at' => now()->format('H:i:s'),
            'ticket' => $ticket ? [
                'code' => $ticket->code,
                'category' => $ticket->category?->name,
                'requires_id_proof' => (bool) $ticket->category?->requires_id_proof,
                'trip_type' => $ticket->trip_type->label(),
                'travel_date' => $ticket->travel_date->toDateString(),
                'status' => $ticket->status->label(),
                'booking_no' => $ticket->booking?->booking_no,
                'up_used_at' => $ticket->up_used_at?->format('Y-m-d H:i'),
                'down_used_at' => $ticket->down_used_at?->format('Y-m-d H:i'),
            ] : null,
        ];
    }
}
