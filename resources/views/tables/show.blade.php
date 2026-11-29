@extends('layouts.app')

@section('title', 'Table ' . $table['table_number'])

@section('content')
@php
    $id = (int) $table['id'];
    $capacity = (int) $table['seating_capacity'];
    $status = (string) $table['status'];
    $notes = trim((string) ($table['notes'] ?? ''));
    $createdFormatted = !empty($table['created_at']) ? \Illuminate\Support\Carbon::parse($table['created_at'])->format('M j, Y · g:i A') : '—';
    $updatedFormatted = !empty($table['updated_at']) ? \Illuminate\Support\Carbon::parse($table['updated_at'])->format('M j, Y · g:i A') : '—';
@endphp

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('tables.index') }}">Tables</a>
    <span aria-hidden="true">/</span>
    <span>Table {{ $table['table_number'] }}</span>
</nav>

<section class="page-header">
    <div class="detail-title-group">
        <div class="detail-title-row">
            <h1 class="page-title">Table {{ $table['table_number'] }}</h1>
            <span class="status-badge status-badge--{{ $status }}">
                <span class="status-dot status-dot--{{ $status }}" aria-hidden="true"></span>
                {{ $statuses[$status] ?? ucfirst($status) }}
            </span>
        </div>
        <p class="page-subtitle">
            Located in <strong>{{ $table['section'] }}</strong> · Seats {{ $capacity }} {{ $capacity === 1 ? 'guest' : 'guests' }}
        </p>
    </div>

    <div class="page-actions">
        @if ($status === 'available')
            <a href="{{ route('tables.reserve', ['id' => $id]) }}" class="btn btn-primary">Reserve &amp; Generate Bill</a>
        @else
            <a href="{{ route('bills.create', ['table_id' => $id]) }}" class="btn btn-secondary">Generate Bill</a>
        @endif
        <a href="{{ route('tables.edit', ['id' => $id]) }}" class="btn btn-secondary">Edit Table</a>
        <a href="{{ route('tables.delete', ['id' => $id]) }}" class="btn btn-danger-outline">Delete Table</a>
    </div>
</section>

<div class="detail-layout">
    <section class="card detail-card">
        <h2 class="card-section-title">Table Details</h2>
        <dl class="detail-list">
            <div class="detail-item">
                <dt>Table Number</dt>
                <dd class="detail-strong">{{ $table['table_number'] }}</dd>
            </div>
            <div class="detail-item">
                <dt>Seating Capacity</dt>
                <dd>
                    <span class="capacity-badge">
                        <strong>{{ $capacity }}</strong>
                        {{ $capacity === 1 ? 'seat' : 'seats' }}
                    </span>
                </dd>
            </div>
            <div class="detail-item">
                <dt>Location / Section</dt>
                <dd><span class="section-tag">{{ $table['section'] }}</span></dd>
            </div>
            <div class="detail-item">
                <dt>Current Status</dt>
                <dd>
                    <span class="status-badge status-badge--{{ $status }}">
                        <span class="status-dot status-dot--{{ $status }}" aria-hidden="true"></span>
                        {{ $statuses[$status] ?? ucfirst($status) }}
                    </span>
                </dd>
            </div>
            <div class="detail-item detail-item--full">
                <dt>Notes</dt>
                <dd>
                    @if ($notes !== '')
                        {!! nl2br(e($notes)) !!}
                    @else
                        <span class="text-muted">No notes recorded for this table.</span>
                    @endif
                </dd>
            </div>
            <div class="detail-item">
                <dt>Created</dt>
                <dd>{{ $createdFormatted }}</dd>
            </div>
            <div class="detail-item">
                <dt>Last Updated</dt>
                <dd>{{ $updatedFormatted }}</dd>
            </div>
        </dl>
    </section>

    <aside class="card detail-sidebar">
        <h2 class="card-section-title">Quick Status Update</h2>
        <p class="sidebar-hint">Change this table's live floor status in one click:</p>
        <div class="quick-status-buttons">
            @foreach ($statuses as $statusKey => $statusLabel)
                @php($isCurrent = $status === $statusKey)
                <form method="post" action="{{ route('tables.status', ['id' => $id]) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $statusKey }}">
                    <input type="hidden" name="redirect_to" value="/tables/{{ $id }}">
                    <button
                        type="submit"
                        class="status-action-btn status-action-btn--{{ $statusKey }} {{ $isCurrent ? 'is-current' : '' }}"
                        @if ($isCurrent) disabled aria-current="true" @endif
                    >
                        <span class="status-dot status-dot--{{ $statusKey }}" aria-hidden="true"></span>
                        <span>{{ $isCurrent ? $statusLabel . ' (Current)' : 'Mark as ' . $statusLabel }}</span>
                    </button>
                </form>
            @endforeach
        </div>

        <hr class="divider">

        <div class="sidebar-nav-links">
            @if ($status === 'available')
                <a href="{{ route('tables.reserve', ['id' => $id]) }}" class="btn btn-primary btn-block" style="margin-bottom: 8px;">Reserve &amp; Generate Bill</a>
            @else
                <a href="{{ route('bills.create', ['table_id' => $id]) }}" class="btn btn-secondary btn-block" style="margin-bottom: 8px;">+ New Bill for Table</a>
            @endif
            <a href="{{ route('tables.index') }}" class="btn btn-ghost btn-block">&larr; Back to All Tables</a>
        </div>
    </aside>
</div>

<section class="card table-card" style="margin-top: 20px;">
    <div class="section-header-row" style="padding: 18px 20px 10px;">
        <div>
            <h2 class="card-section-title" style="margin-bottom: 2px;">Reservations &amp; Bills for Table {{ $table['table_number'] }}</h2>
            <p class="form-help">History of customer reservations and generated bills for this table.</p>
        </div>
        <a href="{{ $status === 'available' ? route('tables.reserve', ['id' => $id]) : route('bills.create', ['table_id' => $id]) }}" class="btn btn-secondary btn-sm">
            {{ $status === 'available' ? '+ Reserve & Bill' : '+ New Bill' }}
        </a>
    </div>

    @if ($tableBills === [])
        <div style="padding: 16px 20px 22px; color: var(--text-muted); font-size: 0.92rem;">
            No bills or reservations recorded for this table yet.
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Bill #</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Guests / Time</th>
                        <th scope="col">Total</th>
                        <th scope="col">Payment</th>
                        <th scope="col" class="col-actions">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tableBills as $tbill)
                        @php($pay = (string) ($tbill['payment_status'] ?? 'pending'))
                        <tr>
                            <td>
                                <a href="{{ route('bills.show', ['id' => $tbill['id']]) }}" class="table-number-link">
                                    {{ $tbill['bill_number'] }}
                                </a>
                            </td>
                            <td>
                                <strong>{{ $tbill['customer_name'] }}</strong>
                                <div class="cell-subtext">{{ $tbill['customer_phone'] }}</div>
                            </td>
                            <td>
                                <span>{{ $tbill['party_size'] }} guests</span>
                                @if (!empty($tbill['reservation_at']))
                                    <div class="cell-subtext">{{ \Illuminate\Support\Carbon::parse($tbill['reservation_at'])->format('M j, Y · g:i A') }}</div>
                                @endif
                            </td>
                            <td><strong>{{ $currency }}{{ number_format((float) $tbill['total'], 2) }}</strong></td>
                            <td>
                                <span class="status-badge status-badge--payment-{{ $pay }}">
                                    {{ ucwords(str_replace('_', ' ', $pay)) }}
                                </span>
                            </td>
                            <td class="col-actions">
                                <a href="{{ route('bills.show', ['id' => $tbill['id']]) }}" class="action-link">Open Bill</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
