<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TripType;
use App\Models\TicketCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<TicketCategory> */
class TicketCategoryFactory extends Factory
{
    protected $model = TicketCategory::class;

    public function definition(): array
    {
        return [
            'code' => Str::upper(Str::random(8)),
            'name' => fake()->unique()->words(2, true),
            'description' => null,
            'requires_id_proof' => false,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /** Attach fares (in rupees) effective from a past date. */
    public function withFares(int $roundTrip = 1000, int $oneWay = 600): static
    {
        return $this->afterCreating(function (TicketCategory $c) use ($roundTrip, $oneWay): void {
            foreach ([TripType::RoundTrip->value => $roundTrip, TripType::UpOnly->value => $oneWay, TripType::DownOnly->value => $oneWay] as $type => $rs) {
                $c->fares()->create(['trip_type' => $type, 'amount' => $rs * 100, 'effective_from' => now()->subYear()->toDateString()]);
            }
        });
    }
}
