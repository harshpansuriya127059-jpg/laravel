<?php

namespace App\Http\Controllers;

use App\Exceptions\DuplicateTableNumberException;
use App\Http\Requests\TableRequest;
use App\Services\BillStore;
use App\Services\TableStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TableController extends Controller
{
    public function __construct(
        private readonly TableStore $store,
        private readonly BillStore $billStore,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = $this->parseFilters($request);
        $tables = $this->store->all($filters);
        $summary = $this->store->summary();
        $sections = $this->store->distinctSections();
        $capacities = $this->store->distinctCapacities();

        $buildFilterUrl = static function (array $overrides) use ($filters): string {
            $params = [
                'status' => $filters['status'],
                'capacity' => $filters['capacity'] !== null ? (string) $filters['capacity'] : '',
                'capacity_mode' => $filters['capacity_mode'],
                'section' => $filters['section'],
                'search' => $filters['search'],
                'sort' => $filters['sort'],
            ];

            foreach ($overrides as $key => $value) {
                $params[$key] = (string) $value;
            }

            $cleaned = [];
            foreach ($params as $key => $value) {
                if ($value === '') {
                    continue;
                }
                if ($key === 'capacity_mode' && ($params['capacity'] ?? '') === '') {
                    continue;
                }
                if ($key === 'sort' && $value === 'number_asc') {
                    continue;
                }
                $cleaned[$key] = $value;
            }

            return $cleaned === []
                ? route('tables.index')
                : route('tables.index', $cleaned);
        };

        return view('tables.index', [
            'tables' => $tables,
            'filters' => $filters,
            'summary' => $summary,
            'sections' => $sections,
            'capacities' => $capacities,
            'statuses' => TableStore::STATUSES,
            'latestBillsByTable' => $this->billStore->latestByTableMap(),
            'currency' => (string) config('tables.currency_symbol', '₹'),
            'buildFilterUrl' => $buildFilterUrl,
        ]);
    }

    public function create(): View
    {
        return view('tables.create', [
            'statuses' => TableStore::STATUSES,
            'sectionSuggestions' => $this->store->sectionSuggestions(),
        ]);
    }

    public function store(TableRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $record = $this->store->create([
                'table_number' => (string) $validated['table_number'],
                'seating_capacity' => (int) $validated['seating_capacity'],
                'section' => (string) $validated['section'],
                'status' => (string) $validated['status'],
                'notes' => (string) ($validated['notes'] ?? ''),
            ]);
        } catch (DuplicateTableNumberException $e) {
            return back()
                ->withInput()
                ->withErrors(['table_number' => $e->getMessage()]);
        }

        $message = sprintf(
            'Table "%s" (%d %s · %s) was added.',
            $record['table_number'],
            (int) $record['seating_capacity'],
            (int) $record['seating_capacity'] === 1 ? 'seat' : 'seats',
            $record['section']
        );

        if ($request->boolean('save_and_new')) {
            return redirect()
                ->route('tables.create')
                ->with('flash', ['type' => 'success', 'message' => $message]);
        }

        return redirect()
            ->route('tables.show', ['id' => $record['id']])
            ->with('flash', ['type' => 'success', 'message' => $message]);
    }

    public function show(int $id): View|Response
    {
        $table = $this->store->find($id);
        if ($table === null) {
            return response()->view('tables.not-found', [], 404);
        }

        return view('tables.show', [
            'table' => $table,
            'statuses' => TableStore::STATUSES,
            'tableBills' => $this->billStore->forTable($id),
            'currency' => (string) config('tables.currency_symbol', '₹'),
        ]);
    }

    public function edit(int $id): View|Response
    {
        $table = $this->store->find($id);
        if ($table === null) {
            return response()->view('tables.not-found', [], 404);
        }

        return view('tables.edit', [
            'table' => $table,
            'statuses' => TableStore::STATUSES,
            'sectionSuggestions' => $this->store->sectionSuggestions(),
        ]);
    }

    public function update(TableRequest $request, int $id): RedirectResponse|Response
    {
        if ($this->store->find($id) === null) {
            return response()->view('tables.not-found', [], 404);
        }

        $validated = $request->validated();

        try {
            $updated = $this->store->update($id, [
                'table_number' => (string) $validated['table_number'],
                'seating_capacity' => (int) $validated['seating_capacity'],
                'section' => (string) $validated['section'],
                'status' => (string) $validated['status'],
                'notes' => (string) ($validated['notes'] ?? ''),
            ]);
        } catch (DuplicateTableNumberException $e) {
            return back()
                ->withInput()
                ->withErrors(['table_number' => $e->getMessage()]);
        }

        if ($updated === null) {
            return response()->view('tables.not-found', [], 404);
        }

        return redirect()
            ->route('tables.show', ['id' => $id])
            ->with('flash', [
                'type' => 'success',
                'message' => sprintf('Table "%s" was updated successfully.', $updated['table_number']),
            ]);
    }

    public function delete(int $id): View|Response
    {
        $table = $this->store->find($id);
        if ($table === null) {
            return response()->view('tables.not-found', [], 404);
        }

        return view('tables.delete', [
            'table' => $table,
            'statuses' => TableStore::STATUSES,
        ]);
    }

    public function destroy(int $id): RedirectResponse|Response
    {
        $table = $this->store->find($id);
        if ($table === null) {
            return response()->view('tables.not-found', [], 404);
        }

        $tableNumber = (string) $table['table_number'];
        $this->store->delete($id);

        return redirect()
            ->route('tables.index')
            ->with('flash', [
                'type' => 'success',
                'message' => sprintf('Table "%s" has been deleted.', $tableNumber),
            ]);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $redirectTarget = $this->sanitizeLocalRedirect($request->input('redirect_to'));

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(TableStore::STATUSES))],
        ]);

        $updated = $this->store->updateStatus($id, (string) $validated['status']);
        if ($updated === null) {
            return redirect()
                ->route('tables.index')
                ->with('flash', ['type' => 'error', 'message' => 'The selected table no longer exists.']);
        }

        $label = TableStore::STATUSES[$updated['status']] ?? ucfirst((string) $updated['status']);

        return redirect($redirectTarget)->with('flash', [
            'type' => 'success',
            'message' => sprintf('Table "%s" marked as %s.', $updated['table_number'], $label),
        ]);
    }

    /**
     * @return array{
     *   status: string,
     *   capacity: int|null,
     *   capacity_raw: string,
     *   capacity_mode: string,
     *   capacity_error: string|null,
     *   section: string,
     *   search: string,
     *   sort: string,
     *   has_active_filters: bool
     * }
     */
    private function parseFilters(Request $request): array
    {
        $status = strtolower(trim((string) $request->query('status', '')));
        if (!array_key_exists($status, TableStore::STATUSES)) {
            $status = '';
        }

        $capacityRaw = trim((string) $request->query('capacity', ''));
        $capacity = null;
        $capacityError = null;
        if ($capacityRaw !== '') {
            if (preg_match('/^\d+$/', $capacityRaw) && (int) $capacityRaw > 0) {
                $capacity = (int) $capacityRaw;
            } else {
                $capacityError = 'Capacity filter must be a positive whole number.';
            }
        }

        $capacityMode = $request->query('capacity_mode', 'exact') === 'min' ? 'min' : 'exact';
        $section = trim((string) $request->query('section', ''));
        $search = trim((string) $request->query('search', ''));
        $sort = trim((string) $request->query('sort', 'number_asc'));
        if (!in_array($sort, ['number_asc', 'capacity_asc', 'capacity_desc', 'status', 'updated_desc'], true)) {
            $sort = 'number_asc';
        }

        return [
            'status' => $status,
            'capacity' => $capacity,
            'capacity_raw' => $capacityRaw,
            'capacity_mode' => $capacityMode,
            'capacity_error' => $capacityError,
            'section' => $section,
            'search' => $search,
            'sort' => $sort,
            'has_active_filters' => $status !== '' || $capacity !== null || $capacityRaw !== '' || $section !== '' || $search !== '',
        ];
    }

    private function sanitizeLocalRedirect(?string $target): string
    {
        $fallback = route('tables.index');
        if ($target === null) {
            return $fallback;
        }

        $target = trim($target);
        if ($target === '' || str_contains($target, "\n") || str_contains($target, "\r")) {
            return $fallback;
        }

        // Allow only relative app paths starting with / (not //)
        if (str_starts_with($target, '/') && !str_starts_with($target, '//') && !str_contains($target, '..')) {
            return $target;
        }

        return $fallback;
    }
}
