<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\TripType;
use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Booking::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $maxDate = now()->addDays((int) config('cablecar.max_advance_days'))->toDateString();

        return [
            'travel_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.$maxDate],
            'trip_type' => ['required', Rule::enum(TripType::class)],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'payment_reference' => [
                Rule::requiredIf(fn () => PaymentMethod::tryFrom((string) $this->input('payment_method'))?->requiresReference() ?? false),
                'nullable', 'string', 'max:100',
            ],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'customer_country' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['nullable', 'integer', 'min:0', 'max:'.(int) config('cablecar.max_passengers_per_booking')],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $total = collect((array) $this->input('items'))->sum(fn ($q) => (int) $q);
                if ($total < 1) {
                    $validator->errors()->add('items', 'Add at least one passenger.');
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'payment_reference.required' => 'Transaction ID is required for digital / card payments.',
            'customer_phone.regex' => 'Enter a valid phone number.',
        ];
    }
}
