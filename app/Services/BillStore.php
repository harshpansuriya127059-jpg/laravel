<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;

class BillStore
{
    public const PAYMENT_STATUSES = [
        'pending' => 'Pending',
        'advance_paid' => 'Advance Paid',
        'paid' => 'Paid',
    ];

    public const MENU_PRESETS = [
        ['name' => 'Table Reservation Charge', 'quantity' => 1, 'unit_price' => 500.00],
        ['name' => 'Welcome Mocktails / Drinks', 'quantity' => 2, 'unit_price' => 180.00],
        ['name' => 'Chef Starter Platter', 'quantity' => 1, 'unit_price' => 450.00],
        ['name' => 'Main Course Meal', 'quantity' => 2, 'unit_price' => 550.00],
        ['name' => 'Dessert Special', 'quantity' => 2, 'unit_price' => 220.00],
        ['name' => 'Private Dining Package', 'quantity' => 1, 'unit_price' => 2500.00],
    ];

    public function __construct(
        private readonly string $filePath,
    ) {
    }

    /**
     * @param  array{
     *   payment_status?: string,
     *   table_id?: int|null,
     *   booking_type?: string,
     *   search?: string
     * }  $filters
     * @return array<int, array<string, mixed>>
     */
    public function all(array $filters = []): array
    {
        $state = $this->readState();
        $rows = $state['bills'];

        $paymentStatus = trim((string) ($filters['payment_status'] ?? ''));
        if ($paymentStatus !== '' && array_key_exists($paymentStatus, self::PAYMENT_STATUSES)) {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => ($row['payment_status'] ?? '') === $paymentStatus
            ));
        }

        $tableId = $filters['table_id'] ?? null;
        if (is_int($tableId) && $tableId > 0) {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => (int) ($row['table_id'] ?? 0) === $tableId
            ));
        }

        $bookingType = trim((string) ($filters['booking_type'] ?? ''));
        if ($bookingType !== '' && in_array($bookingType, ['reservation', 'billing'], true)) {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => ($row['booking_type'] ?? 'reservation') === $bookingType
            ));
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $rows = array_values(array_filter(
                $rows,
                static function (array $row) use ($needle): bool {
                    if (
                        str_contains(mb_strtolower((string) ($row['bill_number'] ?? '')), $needle)
                        || str_contains(mb_strtolower((string) ($row['customer_name'] ?? '')), $needle)
                        || str_contains(mb_strtolower((string) ($row['customer_phone'] ?? '')), $needle)
                        || str_contains(mb_strtolower((string) ($row['customer_email'] ?? '')), $needle)
                        || str_contains(mb_strtolower((string) ($row['table_number'] ?? '')), $needle)
                        || str_contains(mb_strtolower((string) ($row['table_section'] ?? '')), $needle)
                    ) {
                        return true;
                    }

                    foreach (($row['items'] ?? []) as $item) {
                        if (str_contains(mb_strtolower((string) ($item['name'] ?? '')), $needle)) {
                            return true;
                        }
                    }

                    return false;
                }
            ));
        }

        usort(
            $rows,
            static fn (array $a, array $b): int => ((int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0))
        );

        return $rows;
    }

    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $state = $this->readState();
        foreach ($state['bills'] as $row) {
            if ((int) ($row['id'] ?? 0) === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forTable(int $tableId): array
    {
        return $this->all(['table_id' => $tableId]);
    }

    public function latestForTable(int $tableId): ?array
    {
        $bills = $this->forTable($tableId);
        return $bills[0] ?? null;
    }

    /**
     * Map of [table_id => latest bill array] for quick lookup on table listings.
     *
     * @return array<int, array<string, mixed>>
     */
    public function latestByTableMap(): array
    {
        $map = [];
        foreach ($this->all() as $bill) {
            $tableId = (int) ($bill['table_id'] ?? 0);
            if ($tableId > 0 && !isset($map[$tableId])) {
                $map[$tableId] = $bill;
            }
        }

        return $map;
    }

    /**
     * @param  array<string, mixed>  $table
     * @param  array{
     *   booking_type?: string,
     *   customer_name: string,
     *   customer_phone: string,
     *   customer_email?: string,
     *   party_size: int,
     *   reservation_at?: string,
     *   notes?: string,
     *   items: array<int, array{name: string, quantity: int|string, unit_price: float|int|string}>,
     *   discount?: float|int|string,
     *   tax_rate?: float|int|string,
     *   payment_status: string
     * }  $payload
     * @return array<string, mixed>
     */
    public function create(array $table, array $payload): array
    {
        return $this->mutateState(function (array $state) use ($table, $payload): array {
            $id = (int) $state['next_id'];
            $now = now()->toIso8601String();

            $normalizedItems = [];
            $subtotal = 0.0;
            foreach ($payload['items'] as $item) {
                $qty = max(1, (int) $item['quantity']);
                $unitPrice = round(max(0.0, (float) $item['unit_price']), 2);
                $lineTotal = round($qty * $unitPrice, 2);
                $subtotal = round($subtotal + $lineTotal, 2);

                $normalizedItems[] = [
                    'name' => trim((string) $item['name']),
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $discount = round(min($subtotal, max(0.0, (float) ($payload['discount'] ?? 0))), 2);
            $taxRate = round(min(100.0, max(0.0, (float) ($payload['tax_rate'] ?? 0))), 2);
            $taxable = max(0.0, round($subtotal - $discount, 2));
            $taxAmount = round($taxable * ($taxRate / 100.0), 2);
            $total = round($taxable + $taxAmount, 2);

            $paymentStatus = strtolower(trim((string) ($payload['payment_status'] ?? 'pending')));
            if (!array_key_exists($paymentStatus, self::PAYMENT_STATUSES)) {
                $paymentStatus = 'pending';
            }

            $bookingType = ($payload['booking_type'] ?? 'reservation') === 'billing' ? 'billing' : 'reservation';

            $record = [
                'id' => $id,
                'bill_number' => sprintf('BILL-%04d', $id),
                'booking_type' => $bookingType,
                'table_id' => (int) $table['id'],
                'table_number' => (string) $table['table_number'],
                'table_section' => (string) $table['section'],
                'table_capacity' => (int) $table['seating_capacity'],
                'customer_name' => trim((string) $payload['customer_name']),
                'customer_phone' => trim((string) $payload['customer_phone']),
                'customer_email' => trim((string) ($payload['customer_email'] ?? '')),
                'party_size' => (int) $payload['party_size'],
                'reservation_at' => trim((string) ($payload['reservation_at'] ?? '')),
                'notes' => trim((string) ($payload['notes'] ?? '')),
                'items' => $normalizedItems,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'payment_status' => $paymentStatus,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $state['next_id'] = $id + 1;
            $state['bills'][] = $record;

            return [$state, $record];
        });
    }

    public function updatePaymentStatus(int $id, string $paymentStatus): ?array
    {
        $normalized = strtolower(trim($paymentStatus));
        if (!array_key_exists($normalized, self::PAYMENT_STATUSES)) {
            throw new InvalidArgumentException('Invalid payment status.');
        }

        return $this->mutateState(function (array $state) use ($id, $normalized): array {
            foreach ($state['bills'] as $index => $row) {
                if ((int) ($row['id'] ?? 0) !== $id) {
                    continue;
                }

                $row['payment_status'] = $normalized;
                $row['updated_at'] = now()->toIso8601String();
                $state['bills'][$index] = $row;

                return [$state, $row];
            }

            return [$state, null];
        });
    }

    public function delete(int $id): bool
    {
        return $this->mutateState(function (array $state) use ($id): array {
            $original = count($state['bills']);
            $state['bills'] = array_values(array_filter(
                $state['bills'],
                static fn (array $row): bool => (int) ($row['id'] ?? 0) !== $id
            ));

            return [$state, count($state['bills']) < $original];
        });
    }

    /**
     * @return array{
     *   total_bills: int,
     *   total_amount: float,
     *   paid_amount: float,
     *   pending_amount: float,
     *   counts: array<string, int>
     * }
     */
    public function summary(): array
    {
        $summary = [
            'total_bills' => 0,
            'total_amount' => 0.0,
            'paid_amount' => 0.0,
            'pending_amount' => 0.0,
            'counts' => [
                'paid' => 0,
                'advance_paid' => 0,
                'pending' => 0,
            ],
        ];

        $state = $this->readState();
        foreach ($state['bills'] as $row) {
            $total = round((float) ($row['total'] ?? 0), 2);
            $status = (string) ($row['payment_status'] ?? 'pending');

            $summary['total_bills']++;
            $summary['total_amount'] = round($summary['total_amount'] + $total, 2);

            if ($status === 'paid') {
                $summary['paid_amount'] = round($summary['paid_amount'] + $total, 2);
            } else {
                $summary['pending_amount'] = round($summary['pending_amount'] + $total, 2);
            }

            if (isset($summary['counts'][$status])) {
                $summary['counts'][$status]++;
            }
        }

        return $summary;
    }

    /**
     * @return array{next_id: int, bills: array<int, array<string, mixed>>}
     */
    private function readState(): array
    {
        if (!is_file($this->filePath)) {
            return [
                'next_id' => 1,
                'bills' => [],
            ];
        }

        $fp = fopen($this->filePath, 'rb');
        if ($fp === false) {
            throw new RuntimeException('Unable to open bills storage file for reading.');
        }

        try {
            flock($fp, LOCK_SH);
            $raw = stream_get_contents($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }

        return $this->decodeState($raw !== false ? $raw : '');
    }

    /**
     * @template T
     * @param  callable(array{next_id: int, bills: array<int, array<string, mixed>>}): array{0: array{next_id: int, bills: array<int, array<string, mixed>>}, 1: T}  $callback
     * @return T
     */
    private function mutateState(callable $callback): mixed
    {
        $dir = dirname($this->filePath);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Unable to create storage directory: ' . $dir);
        }

        $fp = fopen($this->filePath, 'c+b');
        if ($fp === false) {
            throw new RuntimeException('Unable to open bills storage file for writing.');
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                throw new RuntimeException('Unable to acquire lock on bills storage file.');
            }

            rewind($fp);
            $raw = stream_get_contents($fp);
            $state = $this->decodeState($raw !== false ? $raw : '');

            [$newState, $result] = $callback($state);

            $encoded = json_encode(
                $newState,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR
            );
            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, $encoded . PHP_EOL);
            fflush($fp);
            flock($fp, LOCK_UN);

            return $result;
        } finally {
            fclose($fp);
        }
    }

    /**
     * @return array{next_id: int, bills: array<int, array<string, mixed>>}
     */
    private function decodeState(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [
                'next_id' => 1,
                'bills' => [],
            ];
        }

        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Bills storage file contains invalid JSON.');
        }

        $bills = is_array($decoded['bills'] ?? null) ? array_values($decoded['bills']) : [];
        $maxId = 0;
        foreach ($bills as $index => $row) {
            $maxId = max($maxId, (int) ($row['id'] ?? 0));
            $bills[$index]['subtotal'] = (float) ($row['subtotal'] ?? 0);
            $bills[$index]['discount'] = (float) ($row['discount'] ?? 0);
            $bills[$index]['tax_rate'] = (float) ($row['tax_rate'] ?? 0);
            $bills[$index]['tax_amount'] = (float) ($row['tax_amount'] ?? 0);
            $bills[$index]['total'] = (float) ($row['total'] ?? 0);
        }

        return [
            'next_id' => max($maxId + 1, (int) ($decoded['next_id'] ?? 1)),
            'bills' => $bills,
        ];
    }
}
