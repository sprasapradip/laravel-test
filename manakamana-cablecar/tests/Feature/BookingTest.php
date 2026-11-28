<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\TicketStatus;
use App\Models\Booking;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $counter;

    private TicketCategory $adult;

    private TicketCategory $child;

    protected function setUp(): void
    {
        parent::setUp();
        $this->counter = User::factory()->counter()->create();
        $this->adult = TicketCategory::factory()->withFares(1130, 700)->create(['name' => 'Adult']);
        $this->child = TicketCategory::factory()->withFares(565, 350)->create(['name' => 'Child']);
    }

    /** @param array<string, mixed> $overrides */
    private function sale(array $overrides = []): array
    {
        return array_merge([
            'travel_date' => today()->toDateString(),
            'trip_type' => 'round_trip',
            'payment_method' => 'cash',
            'items' => [$this->adult->id => 2, $this->child->id => 1],
        ], $overrides);
    }

    public function test_counter_can_sell_tickets(): void
    {
        $response = $this->actingAs($this->counter)->post('/bookings', $this->sale());

        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('bookings.show', $booking));

        $this->assertSame(3, $booking->passenger_count);
        $this->assertSame((2 * 1130 + 565) * 100, $booking->total_amount);
        $this->assertSame($booking->total_amount, $booking->taxable_amount + $booking->vat_amount);
        $this->assertSame(32500, $booking->vat_amount); // 282500 * 13/113
        $this->assertMatchesRegularExpression('/^MCC-\d{6}-00001$/', $booking->booking_no);
        $this->assertCount(3, $booking->tickets);
        $this->assertTrue($booking->tickets->every(fn ($t) => $t->status === TicketStatus::Active));
        $this->assertDatabaseHas('audit_logs', ['action' => 'booking.created']);
    }

    public function test_booking_numbers_are_sequential(): void
    {
        $this->actingAs($this->counter)->post('/bookings', $this->sale());
        $this->actingAs($this->counter)->post('/bookings', $this->sale());

        $this->assertSame(['00001', '00002'], Booking::query()->orderBy('id')->pluck('booking_no')->map(fn ($n) => substr($n, -5))->all());
    }

    public function test_digital_payment_requires_reference(): void
    {
        $this->actingAs($this->counter)->post('/bookings', $this->sale(['payment_method' => 'esewa']))
            ->assertSessionHasErrors('payment_reference');

        $this->actingAs($this->counter)->post('/bookings', $this->sale(['payment_method' => 'esewa', 'payment_reference' => 'TXN123']))
            ->assertSessionHasNoErrors();
    }

    public function test_rejects_empty_and_past_bookings(): void
    {
        $this->actingAs($this->counter)->post('/bookings', $this->sale(['items' => [$this->adult->id => 0]]))
            ->assertSessionHasErrors('items');

        $this->actingAs($this->counter)->post('/bookings', $this->sale(['travel_date' => today()->subDay()->toDateString()]))
            ->assertSessionHasErrors('travel_date');

        $this->assertSame(0, Booking::count());
    }

    public function test_inactive_category_cannot_be_sold(): void
    {
        $this->adult->update(['is_active' => false]);

        $this->actingAs($this->counter)->post('/bookings', $this->sale())->assertSessionHasErrors('items');
        $this->assertSame(0, Booking::count());
    }

    public function test_future_fare_applies_to_future_travel_date(): void
    {
        $this->adult->fares()->create(['trip_type' => 'round_trip', 'amount' => 200000, 'effective_from' => today()->addDays(5)->toDateString()]);

        $this->actingAs($this->counter)->post('/bookings', $this->sale([
            'travel_date' => today()->addDays(6)->toDateString(),
            'items' => [$this->adult->id => 1],
        ]));

        $this->assertSame(200000, Booking::query()->firstOrFail()->total_amount);
    }

    public function test_gatekeeper_cannot_sell(): void
    {
        $gate = User::factory()->gatekeeper()->create();
        $this->actingAs($gate)->post('/bookings', $this->sale())->assertForbidden();
    }

    public function test_counter_cannot_view_others_booking(): void
    {
        $this->actingAs($this->counter)->post('/bookings', $this->sale());
        $other = User::factory()->counter()->create();

        $this->actingAs($other)->get(route('bookings.show', Booking::first()))->assertForbidden();
    }

    public function test_print_page_renders_qr_codes(): void
    {
        $this->actingAs($this->counter)->post('/bookings', $this->sale());
        $booking = Booking::first();

        $this->actingAs($this->counter)->get(route('bookings.print', $booking))
            ->assertOk()
            ->assertSee('data:image/svg+xml;base64,', false)
            ->assertSee($booking->booking_no);
    }

    public function test_manager_can_cancel_unused_booking(): void
    {
        $this->actingAs($this->counter)->post('/bookings', $this->sale());
        $booking = Booking::first();
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->post(route('bookings.cancel', $booking), ['reason' => 'Customer changed plans'])
            ->assertRedirect(route('bookings.show', $booking));

        $booking->refresh();
        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertTrue($booking->tickets->every(fn ($t) => $t->status === TicketStatus::Cancelled));
    }

    public function test_counter_can_self_cancel_only_within_window(): void
    {
        $this->actingAs($this->counter)->post('/bookings', $this->sale());
        $booking = Booking::first();

        $this->travel(config('cablecar.self_cancel_window_minutes') + 1)->minutes();

        $this->actingAs($this->counter)->post(route('bookings.cancel', $booking), ['reason' => 'Wrong category'])->assertForbidden();
    }

    public function test_cannot_cancel_after_a_ticket_is_used(): void
    {
        $this->actingAs($this->counter)->post('/bookings', $this->sale());
        $booking = Booking::first();
        $booking->tickets()->first()->update(['up_used_at' => now()]);
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->post(route('bookings.cancel', $booking), ['reason' => 'Customer changed plans'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(BookingStatus::Paid, $booking->fresh()->status);
    }
}
