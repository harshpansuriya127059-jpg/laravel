<?php

namespace App\Http\Requests;

use App\Services\BillStore;
use App\Services\TableStore;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReservationBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawItems = $this->input('items', []);
        $filteredItems = [];

        if (is_array($rawItems)) {
            foreach ($rawItems as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $name = trim((string) ($item['name'] ?? ''));
                $qty = trim((string) ($item['quantity'] ?? ''));
                $price = trim((string) ($item['unit_price'] ?? ''));

                // Skip completely blank trailing rows added dynamically in UI
                if ($name === '' && $qty === '' && $price === '') {
                    continue;
                }

                $filteredItems[] = [
                    'name' => $name,
                    'quantity' => $qty,
                    'unit_price' => $price,
                ];
            }

            if ($filteredItems === [] && count($rawItems) > 0) {
                $first = is_array($rawItems[0] ?? null) ? $rawItems[0] : [];
                $filteredItems[] = [
                    'name' => trim((string) ($first['name'] ?? '')),
                    'quantity' => trim((string) ($first['quantity'] ?? '')),
                    'unit_price' => trim((string) ($first['unit_price'] ?? '')),
                ];
            }
        }

        $this->merge([
            'booking_type' => $this->input('booking_type', 'reservation') === 'billing' ? 'billing' : 'reservation',
            'table_id' => trim((string) $this->input('table_id', '')),
            'customer_name' => trim((string) $this->input('customer_name', '')),
            'customer_phone' => trim((string) $this->input('customer_phone', '')),
            'customer_email' => trim((string) $this->input('customer_email', '')),
            'party_size' => trim((string) $this->input('party_size', '')),
            'reservation_at' => trim((string) $this->input('reservation_at', '')),
            'notes' => trim((string) $this->input('notes', '')),
            'discount' => trim((string) $this->input('discount', '0')) ?: '0',
            'tax_rate' => trim((string) $this->input('tax_rate', '5')) === '' ? '0' : trim((string) $this->input('tax_rate', '5')),
            'payment_status' => strtolower(trim((string) $this->input('payment_status', 'pending'))),
            'items' => $filteredItems,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(TableStore $tableStore): array
    {
        $isReservation = $this->input('booking_type', 'reservation') === 'reservation';
        $tableId = (int) $this->input('table_id', 0);
        $table = $tableId > 0 ? $tableStore->find($tableId) : null;

        return [
            'booking_type' => ['required', Rule::in(['reservation', 'billing'])],
            'table_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($table, $isReservation): void {
                    if ($table === null) {
                        $fail('Please select a valid restaurant table.');
                        return;
                    }
                    if ($isReservation && ($table['status'] ?? '') !== 'available') {
                        $fail(sprintf(
                            'Table "%s" is currently %s and cannot be reserved.',
                            $table['table_number'],
                            $table['status']
                        ));
                    }
                },
            ],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]{7,25}$/'],
            'customer_email' => ['nullable', 'email', 'max:120'],
            'party_size' => [
                'required',
                'integer',
                'min:1',
                function (string $attribute, mixed $value, Closure $fail) use ($table): void {
                    if ($table !== null && (int) $value > (int) $table['seating_capacity']) {
                        $fail(sprintf(
                            'Party size (%d) exceeds Table "%s" seating capacity (%d).',
                            (int) $value,
                            $table['table_number'],
                            (int) $table['seating_capacity']
                        ));
                    }
                },
            ],
            'reservation_at' => [$isReservation ? 'required' : 'nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'discount' => [
                'nullable',
                'numeric',
                'min:0',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $subtotal = 0.0;
                    foreach ((array) $this->input('items', []) as $item) {
                        $qty = is_numeric($item['quantity'] ?? null) ? (int) $item['quantity'] : 0;
                        $price = is_numeric($item['unit_price'] ?? null) ? (float) $item['unit_price'] : 0.0;
                        if ($qty > 0 && $price >= 0) {
                            $subtotal += $qty * $price;
                        }
                    }
                    if ((float) $value > round($subtotal, 2)) {
                        $fail('Discount cannot exceed the bill subtotal.');
                    }
                },
            ],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_status' => ['required', Rule::in(array_keys(BillStore::PAYMENT_STATUSES))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'table_id.required' => 'Please choose a table.',
            'customer_name.required' => 'Customer name is required.',
            'customer_phone.required' => 'Customer phone number is required.',
            'customer_phone.regex' => 'Please enter a valid phone number (digits, spaces, +, -, parentheses).',
            'customer_email.email' => 'Please enter a valid email address.',
            'party_size.required' => 'Number of guests is required.',
            'party_size.integer' => 'Number of guests must be a whole number.',
            'party_size.min' => 'At least 1 guest is required.',
            'reservation_at.required' => 'Reservation date and time is required.',
            'reservation_at.date' => 'Please provide a valid reservation date and time.',
            'items.required' => 'Please add at least one item or charge to generate the bill.',
            'items.min' => 'Please add at least one item or charge to generate the bill.',
            'items.*.name.required' => 'Each bill item must have an item name.',
            'items.*.quantity.required' => 'Each bill item must have a quantity.',
            'items.*.quantity.integer' => 'Item quantity must be a whole number.',
            'items.*.quantity.min' => 'Item quantity must be at least 1.',
            'items.*.unit_price.required' => 'Each bill item must have a unit price.',
            'items.*.unit_price.numeric' => 'Item price must be a valid amount.',
            'items.*.unit_price.min' => 'Item price cannot be negative.',
            'discount.min' => 'Discount cannot be negative.',
            'tax_rate.min' => 'Tax rate cannot be negative.',
            'tax_rate.max' => 'Tax rate cannot exceed 100%.',
        ];
    }
}
