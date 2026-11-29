@extends('layouts.app')

@section('title', 'Bills & Reservations')

@section('content')
<section class="page-header">
    <div>
        <h1 class="page-title">Customer Bills &amp; Reservations</h1>
        <p class="page-subtitle">
            Complete billing ledger with customer details, table assignments, itemized charges, and payment statuses.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('reservations.create') }}" class="btn btn-primary">+ Reserve Table &amp; Bill</a>
        <a href="{{ route('bills.create') }}" class="btn btn-secondary">+ Direct Bill</a>
    </div>
</section>

<section class="kpi-grid" aria-label="Billing summary">
    <a href="{{ route('bills.index') }}" class="kpi-card {{ $filters['payment_status'] === '' ? 'is-selected' : '' }}">
        <span class="kpi-label">Total Bills</span>
        <span class="kpi-value">{{ $summary['total_bills'] }}</span>
        <span class="kpi-meta">{{ $currency }}{{ number_format($summary['total_amount'], 2) }} total billed</span>
    </a>

    <a
        href="{{ route('bills.index', ['payment_status' => 'paid']) }}"
        class="kpi-card kpi-card--available {{ $filters['payment_status'] === 'paid' ? 'is-selected' : '' }}"
    >
        <span class="kpi-label">
            <span class="status-dot status-dot--available" aria-hidden="true"></span>
            Paid Bills
        </span>
        <span class="kpi-value">{{ $summary['counts']['paid'] }}</span>
        <span class="kpi-meta">{{ $currency }}{{ number_format($summary['paid_amount'], 2) }} collected</span>
    </a>

    <a
        href="{{ route('bills.index', ['payment_status' => 'advance_paid']) }}"
        class="kpi-card kpi-card--reserved {{ $filters['payment_status'] === 'advance_paid' ? 'is-selected' : '' }}"
    >
        <span class="kpi-label">
            <span class="status-dot status-dot--reserved" aria-hidden="true"></span>
            Advance Paid
        </span>
        <span class="kpi-value">{{ $summary['counts']['advance_paid'] }}</span>
        <span class="kpi-meta">Reservation deposits</span>
    </a>

    <a
        href="{{ route('bills.index', ['payment_status' => 'pending']) }}"
        class="kpi-card kpi-card--occupied {{ $filters['payment_status'] === 'pending' ? 'is-selected' : '' }}"
    >
        <span class="kpi-label">
            <span class="status-dot status-dot--occupied" aria-hidden="true"></span>
            Pending Payment
        </span>
        <span class="kpi-value">{{ $summary['counts']['pending'] }}</span>
        <span class="kpi-meta">{{ $currency }}{{ number_format($summary['pending_amount'], 2) }} open</span>
    </a>
</section>

<section class="card filter-card" aria-label="Filter bills">
    <form method="get" action="{{ route('bills.index') }}" class="filter-form">
        <div class="bills-filter-grid">
            <div class="filter-field">
                <label for="bill_payment_status" class="filter-label">Payment Status</label>
                <select id="bill_payment_status" name="payment_status" class="form-control">
                    <option value="">All Payment Statuses</option>
                    @foreach ($paymentStatuses as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}" {{ $filters['payment_status'] === $statusKey ? 'selected' : '' }}>
                            {{ $statusLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label for="bill_table_filter" class="filter-label">Table</label>
                <select id="bill_table_filter" name="table_id" class="form-control">
                    <option value="">All Tables</option>
                    @foreach ($tables as $tbl)
                        <option value="{{ $tbl['id'] }}" {{ (int) ($filters['table_id'] ?? 0) === (int) $tbl['id'] ? 'selected' : '' }}>
                            Table {{ $tbl['table_number'] }} ({{ $tbl['section'] }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label for="bill_type_filter" class="filter-label">Booking Type</label>
                <select id="bill_type_filter" name="booking_type" class="form-control">
                    <option value="">All Types</option>
                    <option value="reservation" {{ $filters['booking_type'] === 'reservation' ? 'selected' : '' }}>Table Reservation</option>
                    <option value="billing" {{ $filters['booking_type'] === 'billing' ? 'selected' : '' }}>Direct Bill</option>
                </select>
            </div>

            <div class="filter-field">
                <label for="bill_search" class="filter-label">Search</label>
                <input
                    type="search"
                    id="bill_search"
                    name="search"
                    class="form-control"
                    value="{{ $filters['search'] }}"
                    placeholder="Bill #, customer, phone, item..."
                >
            </div>
        </div>

        <div class="filter-actions-row">
            <p class="results-count">
                Showing <strong>{{ count($bills) }}</strong> of <strong>{{ $summary['total_bills'] }}</strong>
                {{ $summary['total_bills'] === 1 ? 'bill' : 'bills' }}
            </p>
            <div class="filter-submit-group">
                @if ($filters['has_active_filters'])
                    <a href="{{ route('bills.index') }}" class="btn btn-ghost btn-sm">Clear Filters</a>
                @endif
                <button type="submit" class="btn btn-secondary btn-sm">Apply Filters</button>
            </div>
        </div>
    </form>
</section>

@if ($bills === [])
    <section class="card empty-state-card">
        <div class="empty-state-icon" aria-hidden="true">🧾</div>
        <h2 class="empty-state-title">
            {{ $filters['has_active_filters'] ? 'No bills match your filters' : 'No customer bills generated yet' }}
        </h2>
        <p class="empty-state-text">
            Reserve an available table with customer details to automatically generate a complete customer bill.
        </p>
        <div class="empty-state-actions">
            @if ($filters['has_active_filters'])
                <a href="{{ route('bills.index') }}" class="btn btn-secondary">Reset Filters</a>
            @endif
            <a href="{{ route('reservations.create') }}" class="btn btn-primary">+ Reserve Table &amp; Generate Bill</a>
        </div>
    </section>
@else
    <section class="card table-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Bill # &amp; Date</th>
                        <th scope="col">Customer Details</th>
                        <th scope="col">Table &amp; Section</th>
                        <th scope="col">Items &amp; Breakdown</th>
                        <th scope="col">Grand Total</th>
                        <th scope="col">Payment Status</th>
                        <th scope="col" class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bills as $bill)
                        @php
                            $billId = (int) $bill['id'];
                            $payStatus = (string) ($bill['payment_status'] ?? 'pending');
                            $created = !empty($bill['created_at']) ? \Illuminate\Support\Carbon::parse($bill['created_at'])->format('M j, Y · g:i A') : '—';
                            $reservedAt = !empty($bill['reservation_at']) ? \Illuminate\Support\Carbon::parse($bill['reservation_at'])->format('M j, Y · g:i A') : null;
                            $items = (array) ($bill['items'] ?? []);
                            $itemSummary = collect($items)->map(fn ($it) => ($it['name'] ?? '') . ' ×' . ($it['quantity'] ?? 1))->implode(', ');
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('bills.show', ['id' => $billId]) }}" class="table-number-link">
                                    {{ $bill['bill_number'] }}
                                </a>
                                <div class="cell-subtext">{{ $created }}</div>
                                <span class="mini-pill">{{ ($bill['booking_type'] ?? 'reservation') === 'reservation' ? 'Reservation' : 'Direct Bill' }}</span>
                            </td>
                            <td>
                                <strong>{{ $bill['customer_name'] }}</strong>
                                <div class="cell-subtext">{{ $bill['customer_phone'] }}</div>
                                @if (!empty($bill['customer_email']))
                                    <div class="cell-subtext">{{ $bill['customer_email'] }}</div>
                                @endif
                                <div class="cell-subtext">
                                    {{ $bill['party_size'] }} {{ (int) $bill['party_size'] === 1 ? 'guest' : 'guests' }}
                                    @if ($reservedAt)
                                        · For {{ $reservedAt }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <a href="{{ route('tables.show', ['id' => $bill['table_id']]) }}" class="table-number-link">
                                    {{ $bill['table_number'] }}
                                </a>
                                <div class="cell-subtext">
                                    {{ $bill['table_section'] }} ({{ $bill['table_capacity'] }} seats)
                                </div>
                            </td>
                            <td class="cell-notes">
                                <div>{{ \Illuminate\Support\Str::limit($itemSummary, 60) }}</div>
                                <div class="cell-subtext">
                                    Sub: {{ $currency }}{{ number_format((float) $bill['subtotal'], 2) }}
                                    @if ((float) ($bill['discount'] ?? 0) > 0)
                                        · Disc: -{{ $currency }}{{ number_format((float) $bill['discount'], 2) }}
                                    @endif
                                    · Tax ({{ number_format((float) ($bill['tax_rate'] ?? 0), 1) }}%): {{ $currency }}{{ number_format((float) ($bill['tax_amount'] ?? 0), 2) }}
                                </div>
                            </td>
                            <td>
                                <strong class="bill-amount-strong">{{ $currency }}{{ number_format((float) $bill['total'], 2) }}</strong>
                            </td>
                            <td>
                                <form method="post" action="{{ route('bills.payment', ['id' => $billId]) }}" class="inline-status-form">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="redirect_to" value="{{ request()->getRequestUri() }}">
                                    <select
                                        name="payment_status"
                                        class="status-select status-select--payment-{{ $payStatus }}"
                                        aria-label="Payment status for {{ $bill['bill_number'] }}"
                                        data-auto-submit
                                    >
                                        @foreach ($paymentStatuses as $statusKey => $statusLabel)
                                            <option value="{{ $statusKey }}" {{ $payStatus === $statusKey ? 'selected' : '' }}>
                                                {{ $statusLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <noscript>
                                        <button type="submit" class="btn btn-xs btn-secondary">Set</button>
                                    </noscript>
                                </form>
                            </td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a href="{{ route('bills.show', ['id' => $billId]) }}" class="action-link">View / Print</a>
                                    <form method="post" action="{{ route('bills.destroy', ['id' => $billId]) }}" style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action-link action-link--danger action-btn-link">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection
