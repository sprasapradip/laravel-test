<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Direction;
use App\Enums\ScanResult;
use App\Enums\Station;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketScan;
use App\Models\User;
use App\Support\TicketToken;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Validates a ticket at a boarding gate and records every attempt.
 *
 * Rules:
 *  - QR signature must verify (rejects forged / mistyped codes without a DB hit)
 *  - Ticket must exist and not be cancelled
 *  - Boarding at base station = UP leg, top station = DOWN leg; trip type must include it
 *  - Each leg can be used once
 *  - First leg must be on the travel date; second leg of a round trip may use the grace period
 *  - Row is locked so two gates scanning the same ticket at once cannot both accept it
 */
final class GateService
{
    public function scan(string $payload, Station $station, User $gatekeeper, ?string $ip = null, ?string $userAgent = null): ScanOutcome
    {
        $direction = $station->boardingDirection();
        $code = TicketToken::verify($payload);

        $outcome = $code === null
            ? new ScanOutcome(ScanResult::InvalidSignature, $direction)
            : DB::transaction(fn () => $this->validateAndConsume($code, $direction, $gatekeeper));

        TicketScan::create([
            'ticket_id' => $outcome->ticket?->id,
            'scanned_payload' => Str::limit($payload, 250, ''),
            'station' => $station,
            'direction' => $direction,
            'result' => $outcome->result,
            'scanned_by' => $gatekeeper->id,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? Str::limit($userAgent, 250, '') : null,
        ]);

        return $outcome;
    }

    private function validateAndConsume(string $code, Direction $direction, User $gatekeeper): ScanOutcome
    {
        /** @var Ticket|null $ticket */
        $ticket = Ticket::query()->where('code', $code)->lockForUpdate()->first();

        if ($ticket === null) {
            return new ScanOutcome(ScanResult::NotFound, $direction);
        }

        $ticket->load(['category', 'booking']);

        if ($ticket->status === TicketStatus::Cancelled) {
            return new ScanOutcome(ScanResult::Cancelled, $direction, $ticket);
        }

        if (! $ticket->trip_type->allows($direction)) {
            return new ScanOutcome(ScanResult::WrongDirection, $direction, $ticket, 'Ticket is '.$ticket->trip_type->label().'.');
        }

        if ($ticket->isUsedFor($direction)) {
            $usedAt = $direction === Direction::Up ? $ticket->up_used_at : $ticket->down_used_at;

            return new ScanOutcome(ScanResult::AlreadyUsed, $direction, $ticket, 'Used at '.$usedAt?->format('Y-m-d H:i').'.');
        }

        if (! $this->isWithinValidity($ticket)) {
            return new ScanOutcome(ScanResult::WrongDate, $direction, $ticket, 'Valid for '.$ticket->travel_date->toDateString().'.');
        }

        $now = now();
        if ($direction === Direction::Up) {
            $ticket->up_used_at = $now;
            $ticket->up_scanned_by = $gatekeeper->id;
        } else {
            $ticket->down_used_at = $now;
            $ticket->down_scanned_by = $gatekeeper->id;
        }
        $ticket->recalculateStatus();
        $ticket->save();

        return new ScanOutcome(ScanResult::Accepted, $direction, $ticket);
    }

    private function isWithinValidity(Ticket $ticket): bool
    {
        $today = CarbonImmutable::today();
        $travel = CarbonImmutable::parse($ticket->travel_date)->startOfDay();

        // Second leg of a round trip (one leg already used) may use the grace period.
        $isReturnLeg = $ticket->up_used_at !== null || $ticket->down_used_at !== null;
        $lastValid = $isReturnLeg ? $travel->addDays(max(0, (int) config('cablecar.return_grace_days'))) : $travel;

        return $today->betweenIncluded($travel, $lastValid);
    }
}
