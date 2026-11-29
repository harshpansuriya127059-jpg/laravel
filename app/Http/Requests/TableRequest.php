<?php

namespace App\Http\Requests;

use App\Services\TableStore;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $section = preg_replace('/\s+/', ' ', (string) $this->input('section', ''));

        $this->merge([
            'table_number' => trim((string) $this->input('table_number', '')),
            'seating_capacity' => trim((string) $this->input('seating_capacity', '')),
            'section' => trim((string) $section),
            'status' => strtolower(trim((string) $this->input('status', 'available'))),
            'notes' => trim((string) $this->input('notes', '')),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(TableStore $store): array
    {
        $routeId = $this->route('id');
        $excludeId = is_numeric($routeId) ? (int) $routeId : null;

        return [
            'table_number' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9][A-Za-z0-9\-\s\.#]{0,19}$/',
                function (string $attribute, mixed $value, Closure $fail) use ($store, $excludeId): void {
                    $candidate = trim((string) $value);
                    if ($candidate !== '' && $store->existsByTableNumber($candidate, $excludeId)) {
                        $fail("Table number \"{$candidate}\" already exists. Please choose a unique table number.");
                    }
                },
            ],
            'seating_capacity' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],
            'section' => [
                'required',
                'string',
                'max:80',
            ],
            'status' => [
                'required',
                Rule::in(array_keys(TableStore::STATUSES)),
            ],
            'notes' => [
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'table_number.required' => 'Table number is required.',
            'table_number.max' => 'Table number must be 20 characters or fewer.',
            'table_number.regex' => 'Table number must start with a letter or digit and only use letters, numbers, spaces, hyphens, dots, or #.',
            'seating_capacity.required' => 'Seating capacity is required.',
            'seating_capacity.integer' => 'Seating capacity must be a positive whole number (e.g., 2, 4, 6).',
            'seating_capacity.min' => 'Seating capacity must be greater than zero (at least 1 seat).',
            'seating_capacity.max' => 'Seating capacity cannot exceed 10,000 seats.',
            'section.required' => 'Location or section is required.',
            'section.max' => 'Location or section must be 80 characters or fewer.',
            'status.in' => 'Status must be Available, Reserved, or Occupied.',
            'notes.max' => 'Notes must be 500 characters or fewer.',
        ];
    }
}
