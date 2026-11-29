@extends('layouts.app')

@section('title', $mode === 'reservation' ? 'Reserve Table & Generate Bill' : 'Generate Customer Bill')

@section('content')
@php
    $isReservation = $mode === 'reservation';
    $formAction = $isReservation ? route('reservations.store') : route('bills.store');
    $selectedTableId = old('table_id', $selectedTable['id'] ?? ($availableTables[0]['id'] ?? ''));
    $defaultReservationAt = old('reservation_at', now()->format('Y-m-d\TH:i'));
    $defaultItems = old('items', [
        ['name' => 'Table Reservation Charge', 'quantity' => 1, 'unit_price' => '500.00'],
    ]);
    if (!is_array($defaultItems) || $defaultItems === []) {
        $defaultItems = [['name' => '', 'quantity' => 1, 'unit_price' => '0']];
    }
    $currentPaymentStatus = old('payment_status', $isReservation ? 'advance_paid' : 'paid');
    $currentDiscount = old('discount', '0');
    $currentTaxRate = old('tax_rate', '5');
@endphp

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('tables.index') }}">Tables</a>
    <span aria-hidden="true">/</span>
    <span>{{ $isReservation ? 'Reserve Table & Generate Bill' : 'Generate Bill' }}</span>
</nav>

<section class="page-header">
    <div>
        <h1 class="page-title">
            {{ $isReservation ? 'Reserve Table & Generate Bill' : 'Generate Customer Bill' }}
        </h1>
        <p class="page-subtitle">
            @if ($isReservation)
                Book an available table with customer details, add charges or menu items, and issue a bill in the customer's name.
            @else
                Create an itemized customer bill linked to any restaurant table.
            @endif
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('bills.index') }}" class="btn btn-secondary">All Bills</a>
        @if ($isReservation)
            <a href="{{ route('bills.create') }}" class="btn btn-ghost">Direct Bill (Any Table)</a>
        @else
            <a href="{{ route('reservations.create') }}" class="btn btn-ghost">Reserve Available Table</a>
        @endif
    </div>
</section>

@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <div class="alert-content">
            <strong>Please review the highlighted fields before generating the bill:</strong>
            <ul class="error-summary-list">
                @foreach ($errors->all() as $errorMsg)
                    <li>{{ $errorMsg }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

@if ($isReservation && $availableTables === [])
    <section class="card empty-state-card">
        <div class="empty-state-icon" aria-hidden="true">!</div>
        <h2 class="empty-state-title">No available tables right now</h2>
        <p class="empty-state-text">
            All restaurant tables are currently reserved or occupied. Free a table or create a direct bill for an active table.
        </p>
        <div class="empty-state-actions">
            <a href="{{ route('tables.index') }}" class="btn btn-primary">View All Tables</a>
            <a href="{{ route('bills.create') }}" class="btn btn-secondary">Generate Direct Bill</a>
        </div>
    </section>
@else
    <form method="post" action="{{ $formAction }}" class="reserve-layout" data-bill-form novalidate>
        @csrf
        <input type="hidden" name="booking_type" value="{{ $isReservation ? 'reservation' : 'billing' }}">

        <div class="reserve-main">
            <section class="card form-section-card">
                <h2 class="card-section-title">1. Table &amp; Booking Details</h2>
                <div class="form-grid">
                    <div class="form-group {{ $errors->has('table_id') ? 'has-error' : '' }}">
                        <label for="bill_table_id" class="form-label">
                            Select Table <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <select
                            id="bill_table_id"
                            name="table_id"
                            class="form-control"
                            required
                            data-table-select
                            aria-invalid="{{ $errors->has('table_id') ? 'true' : 'false' }}"
                        >
                            <option value="">Choose a table...</option>
                            @foreach ($availableTables as $tbl)
                                <option
                                    value="{{ $tbl['id'] }}"
                                    data-capacity="{{ $tbl['seating_capacity'] }}"
                                    data-section="{{ $tbl['section'] }}"
                                    data-number="{{ $tbl['table_number'] }}"
                                    {{ (string) $selectedTableId === (string) $tbl['id'] ? 'selected' : '' }}
                                >
                                    Table {{ $tbl['table_number'] }} · {{ $tbl['section'] }} ({{ $tbl['seating_capacity'] }} seats){{ !$isReservation ? ' [' . ucfirst($tbl['status']) . ']' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('table_id')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group {{ $errors->has('party_size') ? 'has-error' : '' }}">
                        <label for="party_size" class="form-label">
                            Number of Guests <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="number"
                            id="party_size"
                            name="party_size"
                            class="form-control"
                            min="1"
                            step="1"
                            value="{{ old('party_size', $selectedTable['seating_capacity'] ?? 2) }}"
                            placeholder="e.g. 4"
                            required
                            aria-invalid="{{ $errors->has('party_size') ? 'true' : 'false' }}"
                        >
                        <p class="form-help" data-capacity-hint>Must fit within the selected table's seating capacity.</p>
                        @error('party_size')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group {{ $errors->has('reservation_at') ? 'has-error' : '' }}">
                        <label for="reservation_at" class="form-label">
                            Reservation Date &amp; Time
                            @if ($isReservation)
                                <span class="required-mark" aria-hidden="true">*</span>
                            @else
                                <span class="optional-tag">(Optional)</span>
                            @endif
                        </label>
                        <input
                            type="datetime-local"
                            id="reservation_at"
                            name="reservation_at"
                            class="form-control"
                            value="{{ $defaultReservationAt }}"
                            @if ($isReservation) required @endif
                        >
                        @error('reservation_at')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @if (!$isReservation)
                        <div class="form-group">
                            <label for="set_table_status" class="form-label">
                                Update Table Status <span class="optional-tag">(Optional)</span>
                            </label>
                            <select id="set_table_status" name="set_table_status" class="form-control">
                                <option value="">Keep current table status</option>
                                <option value="reserved" {{ old('set_table_status') === 'reserved' ? 'selected' : '' }}>Mark Table Reserved</option>
                                <option value="occupied" {{ old('set_table_status') === 'occupied' ? 'selected' : '' }}>Mark Table Occupied</option>
                                <option value="available" {{ old('set_table_status') === 'available' ? 'selected' : '' }}>Mark Table Available (Settled)</option>
                            </select>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card form-section-card">
                <h2 class="card-section-title">2. Customer Details</h2>
                <div class="form-grid">
                    <div class="form-group {{ $errors->has('customer_name') ? 'has-error' : '' }}">
                        <label for="customer_name" class="form-label">
                            Customer Name <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="text"
                            id="customer_name"
                            name="customer_name"
                            class="form-control"
                            value="{{ old('customer_name', '') }}"
                            placeholder="e.g. Rahul Sharma"
                            maxlength="100"
                            required
                            aria-invalid="{{ $errors->has('customer_name') ? 'true' : 'false' }}"
                        >
                        @error('customer_name')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group {{ $errors->has('customer_phone') ? 'has-error' : '' }}">
                        <label for="customer_phone" class="form-label">
                            Phone Number <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="tel"
                            id="customer_phone"
                            name="customer_phone"
                            class="form-control"
                            value="{{ old('customer_phone', '') }}"
                            placeholder="e.g. +91 98765 43210"
                            maxlength="25"
                            required
                            aria-invalid="{{ $errors->has('customer_phone') ? 'true' : 'false' }}"
                        >
                        @error('customer_phone')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group {{ $errors->has('customer_email') ? 'has-error' : '' }}">
                        <label for="customer_email" class="form-label">
                            Email <span class="optional-tag">(Optional)</span>
                        </label>
                        <input
                            type="email"
                            id="customer_email"
                            name="customer_email"
                            class="form-control"
                            value="{{ old('customer_email', '') }}"
                            placeholder="e.g. customer@example.com"
                            maxlength="120"
                        >
                        @error('customer_email')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group {{ $errors->has('notes') ? 'has-error' : '' }}">
                        <label for="notes" class="form-label">
                            Special Requests / Notes <span class="optional-tag">(Optional)</span>
                        </label>
                        <input
                            type="text"
                            id="notes"
                            name="notes"
                            class="form-control"
                            value="{{ old('notes', '') }}"
                            placeholder="Birthday cake, window preference, allergies..."
                            maxlength="500"
                        >
                        @error('notes')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section class="card form-section-card">
                <div class="section-header-row">
                    <div>
                        <h2 class="card-section-title" style="margin-bottom: 4px;">3. Bill Items &amp; Charges</h2>
                        <p class="form-help">Add menu items, packages, or reservation cover charges for the customer's bill.</p>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm" data-add-item>
                        + Add Item
                    </button>
                </div>

                <div class="quick-chips" style="margin-top: 12px; margin-bottom: 14px;" aria-label="Quick menu presets">
                    <span class="quick-filter-title">Quick add:</span>
                    @foreach ($menuPresets as $preset)
                        <button
                            type="button"
                            class="chip-btn"
                            data-preset-item
                            data-preset-name="{{ $preset['name'] }}"
                            data-preset-qty="{{ $preset['quantity'] }}"
                            data-preset-price="{{ number_format($preset['unit_price'], 2, '.', '') }}"
                        >
                            + {{ $preset['name'] }} ({{ $currency }}{{ number_format($preset['unit_price'], 0) }})
                        </button>
                    @endforeach
                </div>

                <div class="bill-items-list" data-bill-items>
                    <div class="bill-items-header" aria-hidden="true">
                        <span>Item / Description</span>
                        <span>Qty</span>
                        <span>Unit Price ({{ $currency }})</span>
                        <span>Amount</span>
                        <span></span>
                    </div>

                    @foreach ($defaultItems as $idx => $item)
                        <div class="bill-item-row" data-bill-row>
                            <div class="bill-item-cell">
                                <input
                                    type="text"
                                    name="items[{{ $idx }}][name]"
                                    class="form-control"
                                    value="{{ $item['name'] ?? '' }}"
                                    placeholder="Item or charge description"
                                    maxlength="100"
                                    required
                                    data-item-name
                                    aria-label="Item description"
                                >
                            </div>
                            <div class="bill-item-cell">
                                <input
                                    type="number"
                                    name="items[{{ $idx }}][quantity]"
                                    class="form-control"
                                    value="{{ $item['quantity'] ?? 1 }}"
                                    min="1"
                                    max="500"
                                    step="1"
                                    required
                                    data-item-qty
                                    aria-label="Quantity"
                                >
                            </div>
                            <div class="bill-item-cell">
                                <input
                                    type="number"
                                    name="items[{{ $idx }}][unit_price]"
                                    class="form-control"
                                    value="{{ $item['unit_price'] ?? 0 }}"
                                    min="0"
                                    max="100000"
                                    step="0.01"
                                    required
                                    data-item-price
                                    aria-label="Unit price"
                                >
                            </div>
                            <div class="bill-item-total">
                                <span data-item-line-total>{{ $currency }}0.00</span>
                            </div>
                            <div class="bill-item-remove">
                                <button type="button" class="btn btn-ghost btn-xs" data-remove-item aria-label="Remove item">Remove</button>
                            </div>
                        </div>
                    @endforeach
                </div>

                @error('items')
                    <p class="form-error" style="margin-top: 8px;">{{ $message }}</p>
                @enderror

                <div class="form-grid" style="margin-top: 18px;">
                    <div class="form-group {{ $errors->has('discount') ? 'has-error' : '' }}">
                        <label for="discount" class="form-label">Discount ({{ $currency }})</label>
                        <input
                            type="number"
                            id="discount"
                            name="discount"
                            class="form-control"
                            min="0"
                            step="0.01"
                            value="{{ $currentDiscount }}"
                            data-bill-discount
                        >
                        @error('discount')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group {{ $errors->has('tax_rate') ? 'has-error' : '' }}">
                        <label for="tax_rate" class="form-label">Tax / GST (%)</label>
                        <input
                            type="number"
                            id="tax_rate"
                            name="tax_rate"
                            class="form-control"
                            min="0"
                            max="100"
                            step="0.1"
                            value="{{ $currentTaxRate }}"
                            data-bill-tax
                        >
                        @error('tax_rate')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <fieldset class="form-group" style="margin-top: 16px;">
                    <legend class="form-label">Payment Status</legend>
                    <div class="status-radio-grid">
                        @foreach ($paymentStatuses as $statusKey => $statusLabel)
                            <label class="status-radio-card status-radio-card--payment-{{ $statusKey }}">
                                <input
                                    type="radio"
                                    name="payment_status"
                                    value="{{ $statusKey }}"
                                    {{ $currentPaymentStatus === $statusKey ? 'checked' : '' }}
                                    required
                                >
                                <span class="status-radio-body">
                                    <span class="status-radio-title">{{ $statusLabel }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </section>
        </div>

        <aside class="card bill-summary-sidebar">
            <h2 class="card-section-title">Bill Summary</h2>
            <p class="sidebar-hint" data-selected-table-label>Select a table and add items to preview the customer bill.</p>

            <dl class="bill-totals-list">
                <div class="bill-total-row">
                    <dt>Subtotal</dt>
                    <dd data-summary-subtotal data-currency="{{ $currency }}">{{ $currency }}0.00</dd>
                </div>
                <div class="bill-total-row">
                    <dt>Discount</dt>
                    <dd data-summary-discount>-{{ $currency }}0.00</dd>
                </div>
                <div class="bill-total-row">
                    <dt>Tax (<span data-summary-tax-rate>{{ $currentTaxRate }}</span>%)</dt>
                    <dd data-summary-tax>{{ $currency }}0.00</dd>
                </div>
                <div class="bill-total-row bill-total-row--grand">
                    <dt>Grand Total</dt>
                    <dd data-summary-grand>{{ $currency }}0.00</dd>
                </div>
            </dl>

            <div class="bill-sidebar-actions">
                <button type="submit" class="btn btn-primary btn-block">
                    {{ $isReservation ? 'Reserve Table & Generate Bill' : 'Generate Customer Bill' }}
                </button>
                <a href="{{ route('tables.index') }}" class="btn btn-ghost btn-block">Cancel</a>
            </div>
        </aside>
    </form>
@endif
@endsection
