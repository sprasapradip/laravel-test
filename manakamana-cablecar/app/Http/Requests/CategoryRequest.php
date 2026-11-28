<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TripType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-settings') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code'))),
            'is_active' => $this->boolean('is_active'),
            'requires_id_proof' => $this->boolean('requires_id_proof'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $id = $this->route('category')?->id;
        $creating = $id === null;

        $rules = [
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_]+$/', Rule::unique('ticket_categories', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
            'requires_id_proof' => ['boolean'],
        ];

        // Initial fares when creating a category (later changes go through the fare history form).
        foreach (TripType::cases() as $type) {
            $rules['fares.'.$type->value] = [$creating ? 'nullable' : 'prohibited', 'numeric', 'min:0', 'max:1000000'];
        }

        return $rules;
    }
}
