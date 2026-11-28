<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Station;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ScanTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('scan-tickets') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'payload' => ['required', 'string', 'max:255'],
            // Gatekeepers are pinned to their assigned station; supervisors may choose.
            'station' => ['nullable', Rule::enum(Station::class)],
        ];
    }

    public function station(): Station
    {
        $user = $this->user();

        if ($user->station !== null && ! $user->isSupervisor()) {
            return $user->station;
        }

        return Station::tryFrom((string) $this->input('station')) ?? $user->station ?? Station::Base;
    }
}
