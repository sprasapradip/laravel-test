<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TripType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class FareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-settings') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'trip_type' => ['required', Rule::enum(TripType::class)],
            'amount' => ['required', 'numeric', 'min:0', 'max:1000000'],
            // Fares cannot be back-dated: past sales must keep the price they were sold at.
            'effective_from' => [
                'required', 'date_format:Y-m-d', 'after_or_equal:today',
                Rule::unique('fares', 'effective_from')
                    ->where('ticket_category_id', $this->route('category')->id)
                    ->where('trip_type', $this->input('trip_type')),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['effective_from.unique' => 'A fare for this trip type already starts on that date.'];
    }
}
