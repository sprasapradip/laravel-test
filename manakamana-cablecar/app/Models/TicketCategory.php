<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TripType;
use Carbon\CarbonInterface;
use Database\Factories\TicketCategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property bool $is_active
 * @property bool $requires_id_proof
 */
class TicketCategory extends Model
{
    /** @use HasFactory<TicketCategoryFactory> */
    use HasFactory;

    protected $fillable = ['code', 'name', 'description', 'requires_id_proof', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'requires_id_proof' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function fares(): HasMany
    {
        return $this->hasMany(Fare::class);
    }

    /** Fare in force for the given trip type on the given date (latest effective_from <= date). */
    public function fareFor(TripType $tripType, CarbonInterface $date): ?Fare
    {
        return $this->fares()
            ->where('trip_type', $tripType->value)
            ->whereDate('effective_from', '<=', $date->toDateString())
            ->orderByDesc('effective_from')
            ->first();
    }

    /** @param Builder<TicketCategory> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @param Builder<TicketCategory> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }
}
