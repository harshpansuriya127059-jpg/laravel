@extends('layouts.app')

@section('title', $bill['bill_number'] . ' · ' . $bill['customer_name'])

@section('content')
@php
    $billId = (int) $bill['id'];
    $payStatus = (string) ($bill['payment_status'] ?? 'pending');
    $createdFormatted = !empty($bill['created_at']) ? \Illuminate\Support\Carbon::parse($bill['created_at'])->format('M j, Y · g:i A') : '—';
    $reservedFormatted = !empty($bill['reservation_at']) ? \Illuminate\Support\Carbon::parse($bill['reservation_at'])->format('M j, Y · g:i A') : 'Walk-in / Immediate';
    $items = (array) ($bill['items'] ?? []);
@endphp

<nav class="breadcrumb no-print" aria-label="Breadcrumb">
    <a href="{{ route('bills.index') }}">Bills</a>
    <span aria-hidden="true">/</span>
    <span>{{ $bill['bill_number'] }}</span>
</nav>

<section class="page-header no-print">
    <div>
        <div class="detail-title-row">
            <h1 class="page-title">{{ $bill['bill_number'] }}</h1>
            <span class="status-badge status-badge--payment-{{ $payStatus }}">
                {{ $paymentStatuses[$payStatus] ?? ucfirst($payStatus) }}
            </span>
        </div>
        <p class="page-subtitle">
            Customer: <strong>{{ $bill['customer_name'] }}</strong> · Table {{ $bill['table_number'] }} ({{ $bill['table_section'] }})
        </p>
    </div>

    <div class="page-actions">
        <button type="button" class="btn btn-primary" data-print-bill>Print Bill</button>
        @if ($liveTable !== null)
            <a href="{{ route('tables.show', ['id' => $liveTable['id']]) }}" class="btn btn-secondary">View Table {{ $liveTable['table_number'] }}</a>
        @endif
        <a href="{{ route('bills.index') }}" class="btn btn-ghost">All Bills</a>
    </div>
</section>

<div class="detail-layout">
    <article class="card invoice-card">
        <header class="invoice-header">
            <div>
                <h2 class="invoice-brand">TableOps Restaurant</h2>
                <p class="invoice-meta-sub">Official Customer Reservation &amp; Dining Bill</p>
            </div>
            <div class="invoice-meta-right">
                <div class="invoice-number">{{ $bill['bill_number'] }}</div>
                <div class="cell-subtext">Issued: {{ $createdFormatted }}</div>
                <div class="cell-subtext">Type: {{ ($bill['booking_type'] ?? 'reservation') === 'reservation' ? 'Table Reservation' : 'Dining Bill' }}</div>
            </div>
        </header>

        <div class="invoice-parties">
            <div class="invoice-box">
                <h3 class="invoice-box-title">Customer Details</h3>
                <dl class="invoice-dl">
                    <div><dt>Name</dt><dd><strong>{{ $bill['customer_name'] }}</strong></dd></div>
                    <div><dt>Phone</dt><dd>{{ $bill['customer_phone'] }}</dd></div>
                    @if (!empty($bill['customer_email']))
                        <div><dt>Email</dt><dd>{{ $bill['customer_email'] }}</dd></div>
                    @endif
                    <div><dt>Guests</dt><dd>{{ $bill['party_size'] }} {{ (int) $bill['party_size'] === 1 ? 'guest' : 'guests' }}</dd></div>
                    <div><dt>Reservation Time</dt><dd>{{ $reservedFormatted }}</dd></div>
                    @if (!empty($bill['notes']))
                        <div><dt>Notes</dt><dd>{{ $bill['notes'] }}</dd></div>
                    @endif
                </dl>
            </div>

            <div class="invoice-box">
                <h3 class="invoice-box-title">Table Details</h3>
                <dl class="invoice-dl">
                    <div><dt>Table Number</dt><dd><strong>{{ $bill['table_number'] }}</strong></dd></div>
                    <div><dt>Location / Section</dt><dd>{{ $bill['table_section'] }}</dd></div>
                    <div><dt>Table Capacity</dt><dd>{{ $bill['table_capacity'] }} seats</dd></div>
                    <div>
                        <dt>Payment Status</dt>
                        <dd>
                            <span class="status-badge status-badge--payment-{{ $payStatus }}">
                                {{ $paymentStatuses[$payStatus] ?? ucfirst($payStatus) }}
                            </span>
                        </dd>
                    </div>
                    @if ($liveTable !== null)
                        <div>
                            <dt>Live Table Status</dt>
                            <dd>{{ $tableStatuses[$liveTable['status']] ?? ucfirst((string) $liveTable['status']) }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        <div class="table-responsive invoice-items-wrap">
            <table class="data-table invoice-table">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Item / Description</th>
                        <th scope="col">Qty</th>
                        <th scope="col">Unit Price</th>
                        <th scope="col" class="col-actions">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $idx => $item)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td><strong>{{ $item['name'] }}</strong></td>
                            <td>{{ $item['quantity'] }}</td>
                            <td>{{ $currency }}{{ number_format((float) $item['unit_price'], 2) }}</td>
                            <td class="col-actions"><strong>{{ $currency }}{{ number_format((float) $item['line_total'], 2) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="invoice-totals">
            <dl class="bill-totals-list">
                <div class="bill-total-row">
                    <dt>Subtotal</dt>
                    <dd>{{ $currency }}{{ number_format((float) $bill['subtotal'], 2) }}</dd>
                </div>
                <div class="bill-total-row">
                    <dt>Discount</dt>
                    <dd>-{{ $currency }}{{ number_format((float) ($bill['discount'] ?? 0), 2) }}</dd>
                </div>
                <div class="bill-total-row">
                    <dt>Tax ({{ number_format((float) ($bill['tax_rate'] ?? 0), 1) }}%)</dt>
                    <dd>{{ $currency }}{{ number_format((float) ($bill['tax_amount'] ?? 0), 2) }}</dd>
                </div>
                <div class="bill-total-row bill-total-row--grand">
                    <dt>Grand Total</dt>
                    <dd>{{ $currency }}{{ number_format((float) $bill['total'], 2) }}</dd>
                </div>
            </dl>
        </div>

        <footer class="invoice-footer">
            Thank you for dining with us!
        </footer>
    </article>

    <aside class="card detail-sidebar no-print">
        <h2 class="card-section-title">Payment Controls</h2>
        <p class="sidebar-hint">Update this bill's payment status:</p>
        <div class="quick-status-buttons">
            @foreach ($paymentStatuses as $statusKey => $statusLabel)
                @php($isCurrent = $payStatus === $statusKey)
                <form method="post" action="{{ route('bills.payment', ['id' => $billId]) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="payment_status" value="{{ $statusKey }}">
                    <input type="hidden" name="redirect_to" value="/bills/{{ $billId }}">
                    <button
                        type="submit"
                        class="status-action-btn {{ $isCurrent ? 'is-current status-action-btn--payment-' . $statusKey : '' }}"
                        @if ($isCurrent) disabled aria-current="true" @endif
                    >
                        <span>{{ $isCurrent ? $statusLabel . ' (Current)' : 'Mark as ' . $statusLabel }}</span>
                    </button>
                </form>
            @endforeach
        </div>

        @if ($liveTable !== null)
            <hr class="divider">
            <h3 class="card-section-title" style="font-size: 0.95rem;">Table {{ $liveTable['table_number'] }} Status</h3>
            <div class="quick-status-buttons">
                @foreach ($tableStatuses as $tKey => $tLabel)
                    @php($isTblCurrent = $liveTable['status'] === $tKey)
                    <form method="post" action="{{ route('tables.status', ['id' => $liveTable['id']]) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $tKey }}">
                        <input type="hidden" name="redirect_to" value="/bills/{{ $billId }}">
                        <button
                            type="submit"
                            class="status-action-btn status-action-btn--{{ $tKey }} {{ $isTblCurrent ? 'is-current' : '' }}"
                            @if ($isTblCurrent) disabled @endif
                        >
                            <span class="status-dot status-dot--{{ $tKey }}" aria-hidden="true"></span>
                            <span>{{ $isTblCurrent ? $tLabel . ' (Current)' : 'Mark Table ' . $tLabel }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        @endif

        <hr class="divider">

        <form method="post" action="{{ route('bills.destroy', ['id' => $billId]) }}" class="delete-bill-box">
            @csrf
            @method('DELETE')
            @if ($liveTable !== null && $liveTable['status'] !== 'available')
                <label class="checkbox-label">
                    <input type="checkbox" name="release_table" value="1" checked>
                    <span>Also mark Table {{ $liveTable['table_number'] }} as Available</span>
                </label>
            @endif
            <button type="submit" class="btn btn-danger-outline btn-block btn-sm">Delete Bill</button>
        </form>
    </aside>
</div>
@endsection
