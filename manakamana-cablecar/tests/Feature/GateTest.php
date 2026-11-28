<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Station;
use App\Enums\TicketStatus;
use App\Models\Booking;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\BookingService;
use App\Support\TicketToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GateTest extends TestCase
{
    use RefreshDatabase;

    private User $baseGate;

    private User $topGate;

    private TicketCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->baseGate = User::factory()->gatekeeper(Station::Base)->create();
        $this->topGate = User::factory()->gatekeeper(Station::Top)->create();
        $this->category = TicketCategory::factory()->withFares()->create();
    }

    private function issue(string $tripType = 'round_trip', ?string $date = null): Ticket
    {
        $booking = app(BookingService::class)->create(User::factory()->counter()->create(), [
            'travel_date' => $date ?? today()->toDateString(),
            'trip_type' => $tripType,
            'payment_method' => 'cash',
            'items' => [$this->category->id => 1],
        ]);

        return $booking->tickets->first();
    }

    private function scan(User $gate, string $payload, ?string $station = null)
    {
        return $this->actingAs($gate)->postJson('/gate/scan', array_filter(['payload' => $payload, 'station' => $station]));
    }

    public function test_round_trip_up_then_down(): void
    {
        $ticket = $this->issue();
        $payload = TicketToken::payload($ticket->code);

        $this->scan($this->baseGate, $payload)->assertOk()->assertJson(['ok' => true, 'result' => 'accepted']);
        $this->assertSame(TicketStatus::PartiallyUsed, $ticket->fresh()->status);

        $this->scan($this->topGate, $payload)->assertJson(['ok' => true]);
        $this->assertSame(TicketStatus::Used, $ticket->fresh()->status);

        $this->assertDatabaseCount('ticket_scans', 2);
    }

    public function test_same_leg_cannot_be_used_twice(): void
    {
        $payload = TicketToken::payload($this->issue()->code);

        $this->scan($this->baseGate, $payload)->assertJson(['ok' => true]);
        $this->scan($this->baseGate, $payload)->assertJson(['ok' => false, 'result' => 'already_used']);
    }

    public function test_one_way_up_is_rejected_at_top_station(): void
    {
        $payload = TicketToken::payload($this->issue('up_only')->code);

        $this->scan($this->topGate, $payload)->assertJson(['ok' => false, 'result' => 'wrong_direction']);
        $this->scan($this->baseGate, $payload)->assertJson(['ok' => true]);
    }

    public function test_ticket_for_another_day_is_rejected(): void
    {
        $payload = TicketToken::payload($this->issue('round_trip', today()->addDay()->toDateString())->code);

        $this->scan($this->baseGate, $payload)->assertJson(['ok' => false, 'result' => 'wrong_date']);
    }

    public function test_expired_ticket_is_rejected(): void
    {
        $payload = TicketToken::payload($this->issue()->code);
        $this->travel(1)->days();

        $this->scan($this->baseGate, $payload)->assertJson(['ok' => false, 'result' => 'wrong_date']);
    }

    public function test_return_leg_grace_period(): void
    {
        config(['cablecar.return_grace_days' => 1]);
        $payload = TicketToken::payload($this->issue()->code);

        $this->scan($this->baseGate, $payload)->assertJson(['ok' => true]);
        $this->travel(1)->days();
        $this->scan($this->topGate, $payload)->assertJson(['ok' => true]);
    }

    public function test_forged_code_is_rejected_and_logged(): void
    {
        $this->scan($this->baseGate, 'MCC1-ABCDEFGHJK-0000000000')->assertJson(['ok' => false, 'result' => 'invalid_signature']);
        $this->assertDatabaseHas('ticket_scans', ['result' => 'invalid_signature', 'ticket_id' => null]);
    }

    public function test_cancelled_ticket_is_rejected(): void
    {
        $ticket = $this->issue();
        app(BookingService::class)->cancel(Booking::find($ticket->booking_id), User::factory()->manager()->create(), 'Refund issued');

        $this->scan($this->baseGate, TicketToken::payload($ticket->code))->assertJson(['ok' => false, 'result' => 'cancelled']);
    }

    public function test_gatekeeper_cannot_override_assigned_station(): void
    {
        $payload = TicketToken::payload($this->issue('up_only')->code);

        // Base gatekeeper tries to claim Top station: still treated as Base (up) → accepted for up_only.
        $this->scan($this->baseGate, $payload, 'top')->assertJson(['ok' => true, 'direction' => 'Uphill']);
    }

    public function test_counter_staff_cannot_scan(): void
    {
        $this->scan(User::factory()->counter()->create(), 'x')->assertForbidden();
    }

    public function test_public_verify_page_does_not_consume_ticket(): void
    {
        $ticket = $this->issue();

        $this->get(route('verify', TicketToken::payload($ticket->code)))->assertOk()->assertSee($ticket->code);
        $this->assertSame(TicketStatus::Active, $ticket->fresh()->status);

        $this->get(route('verify', 'MCC1-ABCDEFGHJK-0000000000'))->assertOk()->assertSee('not recognised');
    }
}
