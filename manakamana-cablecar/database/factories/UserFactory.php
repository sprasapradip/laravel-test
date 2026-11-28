<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\Station;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => Str::lower(fake()->unique()->userName()),
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'role' => Role::Counter,
            'station' => Station::Base,
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin, 'station' => null]);
    }

    public function manager(): static
    {
        return $this->state(['role' => Role::Manager, 'station' => null]);
    }

    public function counter(Station $station = Station::Base): static
    {
        return $this->state(['role' => Role::Counter, 'station' => $station]);
    }

    public function gatekeeper(Station $station = Station::Base): static
    {
        return $this->state(['role' => Role::Gatekeeper, 'station' => $station]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
