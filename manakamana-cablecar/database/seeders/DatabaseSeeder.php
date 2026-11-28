<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\Station;
use App\Enums\TripType;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAdmin();
        $this->seedCategories();

        if (app()->environment('local')) {
            $this->seedDemoStaff();
        }
    }

    private function seedAdmin(): void
    {
        if (User::query()->where('role', Role::Admin->value)->exists()) {
            return;
        }

        $password = env('SEED_ADMIN_PASSWORD') ?: Str::password(16, symbols: false);

        User::create([
            'name' => 'System Administrator',
            'username' => env('SEED_ADMIN_USERNAME', 'admin'),
            'role' => Role::Admin,
            'password' => $password,
            'is_active' => true,
        ]);

        $this->command?->warn('Admin user created: username='.env('SEED_ADMIN_USERNAME', 'admin')." password={$password}");
        $this->command?->warn('Change this password after first login.');
    }

    /**
     * SAMPLE fares only (NPR, VAT inclusive). Replace with the operator's approved tariff
     * from Admin → Fares before going live.
     */
    private function seedCategories(): void
    {
        $categories = [
            // code, name, description, id proof, [round, up, down]
            ['NEP_ADULT', 'Nepali Adult', null, false, [1000, 600, 500]],
            ['NEP_CHILD', 'Nepali Child', 'Height 90–120 cm', false, [600, 350, 300]],
            ['NEP_STUDENT', 'Nepali Student', 'Valid student ID', true, [700, 400, 350]],
            ['NEP_SENIOR', 'Senior Citizen (Nepali)', '60+ with citizenship / senior ID', true, [500, 300, 250]],
            ['DIFF_ABLED', 'Differently Abled', 'With disability ID card', true, [500, 300, 250]],
            ['SAARC_ADULT', 'SAARC Adult', 'Passport / ID of SAARC country', true, [1800, 1100, 900]],
            ['FOREIGN_ADULT', 'Foreign Adult', null, false, [2800, 1700, 1400]],
            ['FOREIGN_CHILD', 'Foreign Child', 'Height 90–120 cm', false, [1700, 1000, 850]],
        ];

        foreach ($categories as $i => [$code, $name, $desc, $idProof, $prices]) {
            $category = TicketCategory::firstOrCreate(['code' => $code], [
                'name' => $name, 'description' => $desc, 'requires_id_proof' => $idProof,
                'is_active' => true, 'sort_order' => ($i + 1) * 10,
            ]);

            if ($category->fares()->exists()) {
                continue;
            }

            foreach ([TripType::RoundTrip, TripType::UpOnly, TripType::DownOnly] as $j => $type) {
                $category->fares()->create([
                    'trip_type' => $type,
                    'amount' => $prices[$j] * 100,
                    'effective_from' => now()->startOfYear()->toDateString(),
                ]);
            }
        }
    }

    private function seedDemoStaff(): void
    {
        $staff = [
            ['manager', 'Duty Manager', Role::Manager, null],
            ['counter1', 'Counter One (Base)', Role::Counter, Station::Base],
            ['counter2', 'Counter Two (Top)', Role::Counter, Station::Top],
            ['gate1', 'Gate Base', Role::Gatekeeper, Station::Base],
            ['gate2', 'Gate Top', Role::Gatekeeper, Station::Top],
        ];

        foreach ($staff as [$username, $name, $role, $station]) {
            User::firstOrCreate(['username' => $username], [
                'name' => $name, 'role' => $role, 'station' => $station, 'is_active' => true, 'password' => 'password',
            ]);
        }

        $this->command?->info('Demo staff (local only): manager, counter1, counter2, gate1, gate2 — password "password".');
    }
}
