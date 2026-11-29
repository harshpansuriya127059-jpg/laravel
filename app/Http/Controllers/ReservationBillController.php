<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReservationBillRequest;
use App\Services\BillStore;
use App\Services\TableStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservationBillController extends Controller
{
    public function __construct(
        private readonly TableStore $tableStore,
        private readonly BillStore $billStore,
    ) {
    }

    public function createReservation(Request $request, ?int $id = null): View|Response
    {
        $selectedTable = null;
        $requestedId = $id ?? ($request->query('table_id') !== null ? (int) $request->query('table_id') : null);

        if ($requestedId !== null && $requestedId > 0) {
            $selectedTable = $this->tableStore->find($requestedId);
            if ($selectedTable === null) {
                return response()->view('tables.not-found', [], 404);
            }
        }

        $availableTables = $this->tableStore->all(['status' => 'available']);

        return view('reservations.create', [
            'mode' => 'reservation',
            'availableTables' => $availableTables,
            'allTables' => $this->tableStore->all(),
            'selectedTable' => $selectedTable,
            'paymentStatuses' => BillStore::PAYMENT_STATUSES,
            'menuPresets' => BillStore::MENU_PRESETS,
            'currency' => (string) config('tables.currency_symbol', '₹'),
        ]);
    }

    public function storeReservation(ReservationBillRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $table = $this->tableStore->find((int) $validated['table_id']);

        if ($table === null) {
            return back()
                ->withInput()
                ->withErrors(['table_id' => 'The selected table no longer exists.']);
        }

        $bill = $this->billStore->create($table, [
            'booking_type' => 'reservation',
            'customer_name' => (string) $validated['customer_name'],
            'customer_phone' => (string) $validated['customer_phone'],
            'customer_email' => (string) ($validated['customer_email'] ?? ''),
            'party_size' => (int) $validated['party_size'],
            'reservation_at' => (string) ($validated['reservation_at'] ?? ''),
            'notes' => (string) ($validated['notes'] ?? ''),
            'items' => $validated['items'],
            'discount' => (float) ($validated['discount'] ?? 0),
            'tax_rate' => (float) ($validated['tax_rate'] ?? 0),
            'payment_status' => (string) $validated['payment_status'],
        ]);

        $this->tableStore->updateStatus((int) $table['id'], 'reserved');

        return redirect()
            ->route('bills.show', ['id' => $bill['id']])
            ->with('flash', [
                'type' => 'success',
                'message' => sprintf(
                    'Table "%s" reserved for %s and Bill %s generated.',
                    $table['table_number'],
                    $bill['customer_name'],
                    $bill['bill_number']
                ),
            ]);
    }

    public function indexBills(Request $request): View
    {
        $paymentStatus = strtolower(trim((string) $request->query('payment_status', '')));
        if (!array_key_exists($paymentStatus, BillStore::PAYMENT_STATUSES)) {
            $paymentStatus = '';
        }

        $tableIdRaw = trim((string) $request->query('table_id', ''));
        $tableId = preg_match('/^\d+$/', $tableIdRaw) && (int) $tableIdRaw > 0 ? (int) $tableIdRaw : null;

        $bookingType = trim((string) $request->query('booking_type', ''));
        if (!in_array($bookingType, ['reservation', 'billing'], true)) {
            $bookingType = '';
        }

        $search = trim((string) $request->query('search', ''));

        $filters = [
            'payment_status' => $paymentStatus,
            'table_id' => $tableId,
            'booking_type' => $bookingType,
            'search' => $search,
            'has_active_filters' => $paymentStatus !== '' || $tableId !== null || $bookingType !== '' || $search !== '',
        ];

        return view('bills.index', [
            'bills' => $this->billStore->all($filters),
            'summary' => $this->billStore->summary(),
            'filters' => $filters,
            'tables' => $this->tableStore->all(),
            'paymentStatuses' => BillStore::PAYMENT_STATUSES,
            'currency' => (string) config('tables.currency_symbol', '₹'),
        ]);
    }

    public function createBill(Request $request): View|Response
    {
        $selectedTable = null;
        $requestedId = $request->query('table_id') !== null ? (int) $request->query('table_id') : null;

        if ($requestedId !== null && $requestedId > 0) {
            $selectedTable = $this->tableStore->find($requestedId);
            if ($selectedTable === null) {
                return response()->view('tables.not-found', [], 404);
            }
        }

        $allTables = $this->tableStore->all();

        return view('reservations.create', [
            'mode' => 'billing',
            'availableTables' => $allTables,
            'allTables' => $allTables,
            'selectedTable' => $selectedTable,
            'paymentStatuses' => BillStore::PAYMENT_STATUSES,
            'menuPresets' => BillStore::MENU_PRESETS,
            'currency' => (string) config('tables.currency_symbol', '₹'),
        ]);
    }

    public function storeBill(ReservationBillRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $table = $this->tableStore->find((int) $validated['table_id']);

        if ($table === null) {
            return back()
                ->withInput()
                ->withErrors(['table_id' => 'The selected table no longer exists.']);
        }

        $bill = $this->billStore->create($table, [
            'booking_type' => 'billing',
            'customer_name' => (string) $validated['customer_name'],
            'customer_phone' => (string) $validated['customer_phone'],
            'customer_email' => (string) ($validated['customer_email'] ?? ''),
            'party_size' => (int) $validated['party_size'],
            'reservation_at' => (string) ($validated['reservation_at'] ?? now()->format('Y-m-d\TH:i')),
            'notes' => (string) ($validated['notes'] ?? ''),
            'items' => $validated['items'],
            'discount' => (float) ($validated['discount'] ?? 0),
            'tax_rate' => (float) ($validated['tax_rate'] ?? 0),
            'payment_status' => (string) $validated['payment_status'],
        ]);

        $newTableStatus = strtolower(trim((string) $request->input('set_table_status', '')));
        if (array_key_exists($newTableStatus, TableStore::STATUSES)) {
            $this->tableStore->updateStatus((int) $table['id'], $newTableStatus);
        }

        return redirect()
            ->route('bills.show', ['id' => $bill['id']])
            ->with('flash', [
                'type' => 'success',
                'message' => sprintf(
                    'Bill %s generated for %s (Table "%s").',
                    $bill['bill_number'],
                    $bill['customer_name'],
                    $table['table_number']
                ),
            ]);
    }

    public function showBill(int $id): View|Response
    {
        $bill = $this->billStore->find($id);
        if ($bill === null) {
            return response()->view('bills.not-found', [], 404);
        }

        $liveTable = $this->tableStore->find((int) ($bill['table_id'] ?? 0));

        return view('bills.show', [
            'bill' => $bill,
            'liveTable' => $liveTable,
            'paymentStatuses' => BillStore::PAYMENT_STATUSES,
            'tableStatuses' => TableStore::STATUSES,
            'currency' => (string) config('tables.currency_symbol', '₹'),
        ]);
    }

    public function updatePaymentStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'payment_status' => ['required', Rule::in(array_keys(BillStore::PAYMENT_STATUSES))],
        ]);

        $updated = $this->billStore->updatePaymentStatus($id, (string) $validated['payment_status']);
        if ($updated === null) {
            return redirect()
                ->route('bills.index')
                ->with('flash', ['type' => 'error', 'message' => 'The requested bill was not found.']);
        }

        $redirectTo = $this->sanitizeLocalRedirect($request->input('redirect_to'), route('bills.show', ['id' => $id]));
        $label = BillStore::PAYMENT_STATUSES[$updated['payment_status']] ?? ucfirst((string) $updated['payment_status']);

        return redirect($redirectTo)->with('flash', [
            'type' => 'success',
            'message' => sprintf('Bill %s payment status updated to %s.', $updated['bill_number'], $label),
        ]);
    }

    public function destroyBill(Request $request, int $id): RedirectResponse
    {
        $bill = $this->billStore->find($id);
        if ($bill === null) {
            return redirect()
                ->route('bills.index')
                ->with('flash', ['type' => 'error', 'message' => 'The selected bill no longer exists.']);
        }

        $this->billStore->delete($id);

        if ($request->boolean('release_table')) {
            $tableId = (int) ($bill['table_id'] ?? 0);
            if ($tableId > 0 && $this->tableStore->find($tableId) !== null) {
                $this->tableStore->updateStatus($tableId, 'available');
            }
        }

        return redirect()
            ->route('bills.index')
            ->with('flash', [
                'type' => 'success',
                'message' => sprintf('Bill %s has been removed.', $bill['bill_number']),
            ]);
    }

    private function sanitizeLocalRedirect(?string $target, string $fallback): string
    {
        if ($target === null) {
            return $fallback;
        }

        $target = trim($target);
        if ($target === '' || str_contains($target, "\n") || str_contains($target, "\r")) {
            return $fallback;
        }

        if (str_starts_with($target, '/') && !str_starts_with($target, '//') && !str_contains($target, '..')) {
            return $target;
        }

        return $fallback;
    }
}
