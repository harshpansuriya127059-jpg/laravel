@php
    $statusDescriptions = [
        'available' => 'Open and ready to seat guests',
        'reserved' => 'Held for an upcoming reservation',
        'occupied' => 'Currently seated with guests',
    ];
    $currentTableNumber = old('table_number', $table['table_number'] ?? '');
    $currentCapacity = old('seating_capacity', $table['seating_capacity'] ?? '');
    $currentSection = old('section', $table['section'] ?? '');
    $currentStatus = old('status', $table['status'] ?? 'available');
    $currentNotes = old('notes', $table['notes'] ?? '');
@endphp

@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <div class="alert-content">
            <strong>Please fix the following before saving:</strong>
            <ul class="error-summary-list">
                @foreach ($errors->all() as $errorMsg)
                    <li>{{ $errorMsg }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<form method="post" action="{{ $formAction }}" class="table-form" novalidate>
    @csrf
    @if (!empty($formMethod) && strtoupper($formMethod) !== 'POST')
        @method($formMethod)
    @endif

    <div class="form-grid">
        <div class="form-group {{ $errors->has('table_number') ? 'has-error' : '' }}">
            <label for="table_number" class="form-label">
                Table Number <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <input
                type="text"
                id="table_number"
                name="table_number"
                class="form-control"
                value="{{ $currentTableNumber }}"
                placeholder="e.g. T-01, 12, VIP-2"
                maxlength="20"
                required
                autofocus
                aria-invalid="{{ $errors->has('table_number') ? 'true' : 'false' }}"
                aria-describedby="table_number_help {{ $errors->has('table_number') ? 'table_number_error' : '' }}"
            >
            <p id="table_number_help" class="form-help">
                Unique identifier for this table (letters, numbers, spaces, hyphens, dots, or #).
            </p>
            @error('table_number')
                <p id="table_number_error" class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group {{ $errors->has('seating_capacity') ? 'has-error' : '' }}">
            <label for="seating_capacity" class="form-label">
                Seating Capacity <span class="required-mark" aria-hidden="true">*</span>
            </label>
            <input
                type="number"
                id="seating_capacity"
                name="seating_capacity"
                class="form-control"
                value="{{ $currentCapacity }}"
                placeholder="e.g. 4"
                min="1"
                max="10000"
                step="1"
                inputmode="numeric"
                required
                aria-invalid="{{ $errors->has('seating_capacity') ? 'true' : 'false' }}"
                aria-describedby="seating_capacity_help {{ $errors->has('seating_capacity') ? 'seating_capacity_error' : '' }}"
            >
            <div class="quick-chips" aria-label="Quick capacity presets">
                @foreach ([2, 4, 6, 8, 10, 12] as $presetSeats)
                    <button
                        type="button"
                        class="chip-btn"
                        data-fill-target="seating_capacity"
                        data-fill-value="{{ $presetSeats }}"
                    >{{ $presetSeats }} seats</button>
                @endforeach
            </div>
            <p id="seating_capacity_help" class="form-help">
                Must be a positive whole number (1 or greater).
            </p>
            @error('seating_capacity')
                <p id="seating_capacity_error" class="form-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="form-group {{ $errors->has('section') ? 'has-error' : '' }}">
        <label for="section" class="form-label">
            Location or Section <span class="required-mark" aria-hidden="true">*</span>
        </label>
        <input
            type="text"
            id="section"
            name="section"
            class="form-control"
            value="{{ $currentSection }}"
            placeholder="e.g. Main Dining, Patio, Window, Private Room"
            maxlength="80"
            list="section-suggestions"
            required
            aria-invalid="{{ $errors->has('section') ? 'true' : 'false' }}"
            aria-describedby="section_help {{ $errors->has('section') ? 'section_error' : '' }}"
        >
        <datalist id="section-suggestions">
            @foreach ($sectionSuggestions as $suggestion)
                <option value="{{ $suggestion }}"></option>
            @endforeach
        </datalist>
        <div class="quick-chips" aria-label="Quick section presets">
            @foreach (array_slice($sectionSuggestions, 0, 8) as $suggestion)
                <button
                    type="button"
                    class="chip-btn"
                    data-fill-target="section"
                    data-fill-value="{{ $suggestion }}"
                >{{ $suggestion }}</button>
            @endforeach
        </div>
        <p id="section_help" class="form-help">
            Select a dining area above or type a custom location/section name.
        </p>
        @error('section')
            <p id="section_error" class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <fieldset class="form-group {{ $errors->has('status') ? 'has-error' : '' }}">
        <legend class="form-label">
            Table Status <span class="required-mark" aria-hidden="true">*</span>
        </legend>
        <div class="status-radio-grid">
            @foreach ($statuses as $statusValue => $statusLabel)
                <label class="status-radio-card status-radio-card--{{ $statusValue }}">
                    <input
                        type="radio"
                        name="status"
                        value="{{ $statusValue }}"
                        {{ $currentStatus === $statusValue ? 'checked' : '' }}
                        required
                    >
                    <span class="status-radio-body">
                        <span class="status-radio-top">
                            <span class="status-dot status-dot--{{ $statusValue }}" aria-hidden="true"></span>
                            <span class="status-radio-title">{{ $statusLabel }}</span>
                        </span>
                        <span class="status-radio-desc">{{ $statusDescriptions[$statusValue] ?? '' }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('status')
            <p class="form-error">{{ $message }}</p>
        @enderror
    </fieldset>

    <div class="form-group {{ $errors->has('notes') ? 'has-error' : '' }}">
        <label for="notes" class="form-label">
            Notes <span class="optional-tag">(Optional)</span>
        </label>
        <textarea
            id="notes"
            name="notes"
            class="form-control"
            rows="3"
            maxlength="500"
            placeholder="Accessibility details, view notes, high-chair friendly, etc."
            aria-invalid="{{ $errors->has('notes') ? 'true' : 'false' }}"
            @if ($errors->has('notes')) aria-describedby="notes_error" @endif
        >{{ $currentNotes }}</textarea>
        @error('notes')
            <p id="notes_error" class="form-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="form-actions">
        <div class="form-actions-primary">
            <button type="submit" class="btn btn-primary">
                {{ $submitLabel }}
            </button>
            @if (!empty($showSaveAndNew))
                <button type="submit" name="save_and_new" value="1" class="btn btn-secondary">
                    Save &amp; Add Another
                </button>
            @endif
        </div>
        <a href="{{ $cancelUrl }}" class="btn btn-ghost">Cancel</a>
    </div>
</form>
