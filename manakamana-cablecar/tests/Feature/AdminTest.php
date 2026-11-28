<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Http\Controllers\Admin\ReportController;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_category_with_initial_fares(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/categories', [
            'code' => 'nep_adult', 'name' => 'Nepali Adult', 'is_active' => 1,
            'fares' => ['round_trip' => '1000', 'up_only' => '600.50', 'down_only' => ''],
        ])->assertRedirect();

        $category = TicketCategory::query()->where('code', 'NEP_ADULT')->firstOrFail();
        $this->assertSame(2, $category->fares()->count());
        $this->assertSame(60050, $category->fares()->where('trip_type', 'up_only')->value('amount'));
    }

    public function test_fares_cannot_be_backdated(): void
    {
        $admin = User::factory()->admin()->create();
        $category = TicketCategory::factory()->withFares()->create();

        $this->actingAs($admin)->post(route('admin.categories.fares.store', $category), [
            'trip_type' => 'round_trip', 'amount' => 1200, 'effective_from' => today()->subDay()->toDateString(),
        ])->assertSessionHasErrors('effective_from');
    }

    public function test_manager_cannot_manage_settings(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get('/admin/categories')->assertForbidden();
        $this->actingAs($manager)->get('/admin/users')->assertForbidden();
        $this->actingAs($manager)->get('/reports')->assertOk();
    }

    public function test_counter_cannot_view_reports(): void
    {
        $this->actingAs(User::factory()->counter()->create())->get('/reports')->assertForbidden();
    }

    public function test_admin_creates_staff_with_station(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Hari', 'username' => 'Hari.K', 'role' => 'gatekeeper', 'is_active' => 1,
        ])->assertSessionHasErrors(['station', 'password']);

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Hari', 'username' => 'Hari.K', 'role' => 'gatekeeper', 'station' => 'top', 'is_active' => 1,
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect('/admin/users');

        $this->assertDatabaseHas('users', ['username' => 'hari.k', 'role' => 'gatekeeper', 'station' => 'top']);
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'username' => $admin->username, 'role' => 'manager', 'is_active' => 1,
        ])->assertSessionHasErrors('role');

        $this->assertSame(Role::Admin, $admin->fresh()->role);
    }

    public function test_report_totals_and_csv_export(): void
    {
        $category = TicketCategory::factory()->withFares(1000)->create();
        $counter = User::factory()->counter()->create();
        app(BookingService::class)->create($counter, [
            'travel_date' => today()->toDateString(), 'trip_type' => 'round_trip', 'payment_method' => 'cash',
            'items' => [$category->id => 3],
        ]);
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get('/reports')->assertOk()->assertSee('Rs. 3,000.00');

        $csv = $this->actingAs($manager)->get('/reports/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Booking No', $csv);
        $this->assertStringContainsString('3000.00', $csv);
    }

    public function test_csv_formula_injection_is_neutralised(): void
    {
        $this->assertSame("'=cmd()", ReportController::csvSafe('=cmd()'));
        $this->assertSame('normal', ReportController::csvSafe('normal'));
    }

    public function test_all_pages_render_for_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $category = TicketCategory::factory()->withFares()->create();

        foreach (['/dashboard', '/bookings', '/bookings/create', '/gate', '/reports', '/admin/categories', '/admin/categories/create', "/admin/categories/{$category->id}/edit", '/admin/users', '/admin/users/create', '/admin/audit'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
