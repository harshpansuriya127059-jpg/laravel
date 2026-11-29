@extends('layouts.app')

@section('title', 'Floor Tables')

@section('content')
<section class="page-header">
    <div>
        <h1 class="page-title">Restaurant Tables</h1>
        <p class="page-subtitle">
            Maintain dining floor tables, track seating capacity and sections, and monitor real-time availability.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('reservations.create') }}" class="btn btn-secondary">Reserve &amp; Bill</a>
        <a href="{{ route('bills.index') }}" class="btn btn-secondary">View All Bills</a>
        <a href="{{ route('tables.create') }}" class="btn btn-primary">
            <span aria-hidden="true">+</span> Add New Table
        </a>
    </div>
</section>

<section class="kpi-grid" aria-label="Table availability summary">
    <a href="{{ $buildFilterUrl(['status' => '']) }}" class="kpi-card {{ $filters['status'] === '' ? 'is-selected' : '' }}">
        <span class="kpi-label">Total Tables</span>
        <span class="kpi-value">{{ $summary['total_tables'] }}</span>
        <span class="kpi-meta">{{ $summary['total_seats'] }} total seats</span>
    </a>

    @foreach ($statuses as $statusKey => $statusLabel)
        @php($stat = $summary['by_status'][$statusKey])
        <a
            href="{{ $buildFilterUrl(['status' => $filters['status'] === $statusKey ? '' : $statusKey]) }}"
            class="kpi-card kpi-card--{{ $statusKey }} {{ $filters['status'] === $statusKey ? 'is-selected' : '' }}"
        >
            <span class="kpi-label">
                <span class="status-dot status-dot--{{ $statusKey }}" aria-hidden="true"></span>
                {{ $statusLabel }}
            </span>
            <span class="kpi-value">{{ $stat['tables'] }}</span>
            <span class="kpi-meta">{{ $stat['seats'] }} seats</span>
        </a>
    @endforeach
</section>

<section class="card filter-card" aria-label="Filter tables">
    <form method="get" action="{{ route('tables.index') }}" class="filter-form">
        <div class="filter-grid">
            <div class="filter-field">
                <label for="filter_status" class="filter-label">Status</label>
                <select id="filter_status" name="status" class="form-control">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}" {{ $filters['status'] === $statusKey ? 'selected' : '' }}>
                            {{ $statusLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field filter-field--capacity">
                <label for="filter_capacity" class="filter-label">Seating Capacity</label>
                <div class="capacity-input-group">
                    <input
                        type="number"
                        id="filter_capacity"
                        name="capacity"
                        class="form-control"
                        min="1"
                        step="1"
                        inputmode="numeric"
                        value="{{ $filters['capacity_raw'] }}"
                        placeholder="Seats (e.g. 4)"
                        aria-invalid="{{ $filters['capacity_error'] !== null ? 'true' : 'false' }}"
                    >
                    <select
                        id="filter_capacity_mode"
                        name="capacity_mode"
                        class="form-control capacity-mode-select"
                        aria-label="Capacity match mode"
                    >
                        <option value="exact" {{ $filters['capacity_mode'] === 'exact' ? 'selected' : '' }}>Exact (=)</option>
                        <option value="min" {{ $filters['capacity_mode'] === 'min' ? 'selected' : '' }}>At least (≥)</option>
                    </select>
                </div>
                @if ($filters['capacity_error'] !== null)
                    <p class="form-error">{{ $filters['capacity_error'] }}</p>
                @endif
            </div>

            <div class="filter-field">
                <label for="filter_section" class="filter-label">Location / Section</label>
                <select id="filter_section" name="section" class="form-control">
                    <option value="">All Sections</option>
                    @foreach ($sections as $sectionName)
                        <option value="{{ $sectionName }}" {{ strcasecmp($filters['section'], $sectionName) === 0 ? 'selected' : '' }}>
                            {{ $sectionName }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label for="filter_search" class="filter-label">Search</label>
                <input
                    type="search"
                    id="filter_search"
                    name="search"
                    class="form-control"
                    value="{{ $filters['search'] }}"
                    placeholder="Table #, section, notes..."
                >
            </div>

            <div class="filter-field">
                <label for="filter_sort" class="filter-label">Sort By</label>
                <select id="filter_sort" name="sort" class="form-control">
                    <option value="number_asc" {{ $filters['sort'] === 'number_asc' ? 'selected' : '' }}>Table Number (A–Z)</option>
                    <option value="capacity_asc" {{ $filters['sort'] === 'capacity_asc' ? 'selected' : '' }}>Capacity (Low → High)</option>
                    <option value="capacity_desc" {{ $filters['sort'] === 'capacity_desc' ? 'selected' : '' }}>Capacity (High → Low)</option>
                    <option value="status" {{ $filters['sort'] === 'status' ? 'selected' : '' }}>Status (Available first)</option>
                    <option value="updated_desc" {{ $filters['sort'] === 'updated_desc' ? 'selected' : '' }}>Recently Updated</option>
                </select>
            </div>
        </div>

        <div class="filter-actions-row">
            <div class="quick-filter-pills" aria-label="Quick capacity filters">
                @if ($capacities !== [])
                    <span class="quick-filter-title">Quick seats:</span>
                    <a
                        href="{{ $buildFilterUrl(['capacity' => '']) }}"
                        class="pill-link {{ $filters['capacity'] === null ? 'is-active' : '' }}"
                    >Any</a>
                    @foreach ($capacities as $capValue)
                        <a
                            href="{{ $buildFilterUrl(['capacity' => (string) $capValue, 'capacity_mode' => 'exact']) }}"
                            class="pill-link {{ ($filters['capacity'] === $capValue && $filters['capacity_mode'] === 'exact') ? 'is-active' : '' }}"
                        >{{ $capValue }} {{ $capValue === 1 ? 'seat' : 'seats' }}</a>
                    @endforeach
                @endif
            </div>

            <div class="filter-submit-group">
                @if ($filters['has_active_filters'])
                    <a href="{{ route('tables.index') }}" class="btn btn-ghost btn-sm">Clear Filters</a>
                @endif
                <button type="submit" class="btn btn-secondary btn-sm">Apply Filters</button>
            </div>
        </div>
    </form>
</section>

<section class="results-toolbar">
    <p class="results-count">
        Showing <strong>{{ count($tables) }}</strong> of <strong>{{ $summary['total_tables'] }}</strong>
        {{ $summary['total_tables'] === 1 ? 'table' : 'tables' }}
        @if ($filters['has_active_filters'])
            <span class="results-filtered-badge">Filtered</span>
        @endif
    </p>

    @if ($tables !== [])
        <div class="view-switcher" role="group" aria-label="Display mode">
            <button type="button" class="view-switch-btn is-active" data-view-mode="table" aria-pressed="true">
                List View
            </button>
            <button type="button" class="view-switch-btn" data-view-mode="grid" aria-pressed="false">
                Floor Cards
            </button>
        </div>
    @endif
</section>

@if ($tables === [])
    <section class="card empty-state-card">
        @if ($summary['total_tables'] === 0)
            <div class="empty-state-icon" aria-hidden="true">🍽</div>
            <h2 class="empty-state-title">No restaurant tables yet</h2>
            <p class="empty-state-text">
                Start building your dining floor by adding your first table with a unique number, seating capacity, section, and status.
            </p>
            <div class="empty-state-actions">
                <a href="{{ route('tables.create') }}" class="btn btn-primary">+ Add Your First Table</a>
            </div>
        @else
            <div class="empty-state-icon" aria-hidden="true">⌕</div>
            <h2 class="empty-state-title">No tables match these filters</h2>
            <p class="empty-state-text">
                Try adjusting your capacity, status, section, or search criteria to see matching restaurant tables.
            </p>
            <div class="empty-state-actions">
                <a href="{{ route('tables.index') }}" class="btn btn-secondary">Reset All Filters</a>
                <a href="{{ route('tables.create') }}" class="btn btn-primary">+ Add New Table</a>
            </div>
        @endif
    </section>
@else
    @php($redirectTarget = request()->getRequestUri())
    <section class="card table-card" data-view-panel="table">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Table #</th>
                        <th scope="col">Seating Capacity</th>
                        <th scope="col">Location / Section</th>
                        <th scope="col">Status</th>
                        <th scope="col">Notes</th>
                        <th scope="col" class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tables as $table)
                        @php($id = (int) $table['id'])
                        @php($capacity = (int) $table['seating_capacity'])
                        @php($status = (string) $table['status'])
                        @php($notes = trim((string) ($table['notes'] ?? '')))
                        @php($latestBill = $latestBillsByTable[$id] ?? null)
                        <tr>
                            <td>
                                <a href="{{ route('tables.show', ['id' => $id]) }}" class="table-number-link">
                                    {{ $table['table_number'] }}
                                </a>
                            </td>
                            <td>
                                <span class="capacity-badge">
                                    <strong>{{ $capacity }}</strong>
                                    {{ $capacity === 1 ? 'seat' : 'seats' }}
                                </span>
                            </td>
                            <td>
                                <span class="section-tag">{{ $table['section'] }}</span>
                            </td>
                            <td>
                                <form method="post" action="{{ route('tables.status', ['id' => $id]) }}" class="inline-status-form">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="redirect_to" value="{{ $redirectTarget }}">
                                    <select
                                        name="status"
                                        class="status-select status-select--{{ $status }}"
                                        aria-label="Status for table {{ $table['table_number'] }}"
                                        data-auto-submit
                                    >
                                        @foreach ($statuses as $statusKey => $statusLabel)
                                            <option value="{{ $statusKey }}" {{ $status === $statusKey ? 'selected' : '' }}>
                                                {{ $statusLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <noscript>
                                        <button type="submit" class="btn btn-xs btn-secondary">Set</button>
                                    </noscript>
                                </form>
                                @if ($latestBill !== null && $status !== 'available')
                                    <div class="cell-subtext" style="margin-top: 4px;">
                                        <a href="{{ route('bills.show', ['id' => $latestBill['id']]) }}">
                                            {{ $latestBill['bill_number'] }} · {{ $latestBill['customer_name'] }}
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="cell-notes">
                                @if ($notes !== '')
                                    <span title="{{ $notes }}">
                                        {{ \Illuminate\Support\Str::limit($notes, 48) }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    @if ($status === 'available')
                                        <a href="{{ route('tables.reserve', ['id' => $id]) }}" class="action-link action-link--accent">Reserve</a>
                                    @elseif ($latestBill !== null)
                                        <a href="{{ route('bills.show', ['id' => $latestBill['id']]) }}" class="action-link action-link--accent">Bill</a>
                                    @else
                                        <a href="{{ route('bills.create', ['table_id' => $id]) }}" class="action-link action-link--accent">Bill</a>
                                    @endif
                                    <a href="{{ route('tables.show', ['id' => $id]) }}" class="action-link">View</a>
                                    <a href="{{ route('tables.edit', ['id' => $id]) }}" class="action-link">Edit</a>
                                    <a href="{{ route('tables.delete', ['id' => $id]) }}" class="action-link action-link--danger">Delete</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="floor-grid is-hidden" data-view-panel="grid" aria-label="Floor card layout">
        @foreach ($tables as $table)
            @php($id = (int) $table['id'])
            @php($capacity = (int) $table['seating_capacity'])
            @php($status = (string) $table['status'])
            @php($notes = trim((string) ($table['notes'] ?? '')))
            @php($latestBill = $latestBillsByTable[$id] ?? null)
            <article class="card floor-card floor-card--{{ $status }}">
                <div class="floor-card-top">
                    <a href="{{ route('tables.show', ['id' => $id]) }}" class="floor-card-number">
                        Table {{ $table['table_number'] }}
                    </a>
                    <span class="status-badge status-badge--{{ $status }}">
                        <span class="status-dot status-dot--{{ $status }}" aria-hidden="true"></span>
                        {{ $statuses[$status] ?? ucfirst($status) }}
                    </span>
                </div>

                <div class="floor-card-meta">
                    <span class="capacity-badge">
                        <strong>{{ $capacity }}</strong>
                        {{ $capacity === 1 ? 'seat' : 'seats' }}
                    </span>
                    <span class="section-tag">{{ $table['section'] }}</span>
                </div>

                @if ($latestBill !== null && $status !== 'available')
                    <p class="floor-card-notes">
                        <strong>{{ $latestBill['customer_name'] }}</strong> ·
                        <a href="{{ route('bills.show', ['id' => $latestBill['id']]) }}">{{ $latestBill['bill_number'] }}</a>
                    </p>
                @endif

                @if ($notes !== '')
                    <p class="floor-card-notes">{{ $notes }}</p>
                @endif

                <div class="floor-card-footer">
                    @if ($status === 'available')
                        <a href="{{ route('tables.reserve', ['id' => $id]) }}" class="action-link action-link--accent">Reserve</a>
                    @elseif ($latestBill !== null)
                        <a href="{{ route('bills.show', ['id' => $latestBill['id']]) }}" class="action-link action-link--accent">Bill</a>
                    @endif
                    <a href="{{ route('tables.show', ['id' => $id]) }}" class="action-link">View</a>
                    <a href="{{ route('tables.edit', ['id' => $id]) }}" class="action-link">Edit</a>
                    <a href="{{ route('tables.delete', ['id' => $id]) }}" class="action-link action-link--danger">Delete</a>
                </div>
            </article>
        @endforeach
    </section>
@endif
@endsection
