<?php

namespace App\Services;

use App\Exceptions\DuplicateTableNumberException;
use InvalidArgumentException;
use RuntimeException;

class TableStore
{
    public const STATUSES = [
        'available' => 'Available',
        'reserved' => 'Reserved',
        'occupied' => 'Occupied',
    ];

    public const PRESET_SECTIONS = [
        'Main Dining',
        'Window',
        'Patio',
        'Bar',
        'Private Room',
        'Rooftop',
        'Garden',
        'VIP Lounge',
    ];

    public function __construct(
        private readonly string $filePath,
        private readonly bool $seedIfFresh = true,
    ) {
    }

    /**
     * @param  array{
     *   status?: string,
     *   capacity?: int|null,
     *   capacity_mode?: string,
     *   section?: string,
     *   search?: string,
     *   sort?: string
     * }  $filters
     * @return array<int, array<string, mixed>>
     */
    public function all(array $filters = []): array
    {
        $state = $this->readState();
        $rows = $state['tables'];

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && array_key_exists($status, self::STATUSES)) {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => $row['status'] === $status
            ));
        }

        $capacity = $filters['capacity'] ?? null;
        if (is_int($capacity) && $capacity > 0) {
            $mode = ($filters['capacity_mode'] ?? 'exact') === 'min' ? 'min' : 'exact';
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => $mode === 'min'
                    ? (int) $row['seating_capacity'] >= $capacity
                    : (int) $row['seating_capacity'] === $capacity
            ));
        }

        $section = trim((string) ($filters['section'] ?? ''));
        if ($section !== '') {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => strcasecmp((string) $row['section'], $section) === 0
            ));
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $rows = array_values(array_filter(
                $rows,
                static function (array $row) use ($needle): bool {
                    return str_contains(mb_strtolower((string) $row['table_number']), $needle)
                        || str_contains(mb_strtolower((string) $row['section']), $needle)
                        || str_contains(mb_strtolower((string) ($row['notes'] ?? '')), $needle);
                }
            ));
        }

        $sort = (string) ($filters['sort'] ?? 'number_asc');
        usort($rows, static function (array $a, array $b) use ($sort): int {
            return match ($sort) {
                'capacity_asc' => ((int) $a['seating_capacity'] <=> (int) $b['seating_capacity'])
                    ?: strnatcasecmp((string) $a['table_number'], (string) $b['table_number']),
                'capacity_desc' => ((int) $b['seating_capacity'] <=> (int) $a['seating_capacity'])
                    ?: strnatcasecmp((string) $a['table_number'], (string) $b['table_number']),
                'status' => (self::statusOrder((string) $a['status']) <=> self::statusOrder((string) $b['status']))
                    ?: strnatcasecmp((string) $a['table_number'], (string) $b['table_number']),
                'updated_desc' => strcmp((string) $b['updated_at'], (string) $a['updated_at'])
                    ?: ((int) $b['id'] <=> (int) $a['id']),
                default => strnatcasecmp((string) $a['table_number'], (string) $b['table_number']),
            };
        });

        return $rows;
    }

    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $state = $this->readState();
        foreach ($state['tables'] as $row) {
            if ((int) $row['id'] === $id) {
                return $row;
            }
        }

        return null;
    }

    public function existsByTableNumber(string $tableNumber, ?int $excludeId = null): bool
    {
        $state = $this->readState();
        return $this->containsTableNumber($state['tables'], $tableNumber, $excludeId);
    }

    /**
     * @param  array{table_number: string, seating_capacity: int, section: string, status: string, notes?: string}  $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        return $this->mutateState(function (array $state) use ($data): array {
            $tableNumber = trim((string) $data['table_number']);
            if ($this->containsTableNumber($state['tables'], $tableNumber)) {
                throw new DuplicateTableNumberException("Table number \"{$tableNumber}\" already exists.");
            }

            $now = now()->toIso8601String();
            $record = [
                'id' => (int) $state['next_id'],
                'table_number' => $tableNumber,
                'seating_capacity' => (int) $data['seating_capacity'],
                'section' => trim((string) $data['section']),
                'status' => strtolower(trim((string) $data['status'])),
                'notes' => trim((string) ($data['notes'] ?? '')),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $state['next_id'] = ((int) $state['next_id']) + 1;
            $state['seeded'] = true;
            $state['tables'][] = $record;

            return [$state, $record];
        });
    }

    /**
     * @param  array{table_number: string, seating_capacity: int, section: string, status: string, notes?: string}  $data
     * @return array<string, mixed>|null
     */
    public function update(int $id, array $data): ?array
    {
        return $this->mutateState(function (array $state) use ($id, $data): array {
            $tableNumber = trim((string) $data['table_number']);
            if ($this->containsTableNumber($state['tables'], $tableNumber, $id)) {
                throw new DuplicateTableNumberException("Table number \"{$tableNumber}\" already exists.");
            }

            foreach ($state['tables'] as $index => $row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $updated = [
                    'id' => $id,
                    'table_number' => $tableNumber,
                    'seating_capacity' => (int) $data['seating_capacity'],
                    'section' => trim((string) $data['section']),
                    'status' => strtolower(trim((string) $data['status'])),
                    'notes' => trim((string) ($data['notes'] ?? '')),
                    'created_at' => (string) $row['created_at'],
                    'updated_at' => now()->toIso8601String(),
                ];

                $state['tables'][$index] = $updated;
                return [$state, $updated];
            }

            return [$state, null];
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function updateStatus(int $id, string $status): ?array
    {
        $normalizedStatus = strtolower(trim($status));
        if (!array_key_exists($normalizedStatus, self::STATUSES)) {
            throw new InvalidArgumentException('Invalid table status.');
        }

        return $this->mutateState(function (array $state) use ($id, $normalizedStatus): array {
            foreach ($state['tables'] as $index => $row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $row['status'] = $normalizedStatus;
                $row['updated_at'] = now()->toIso8601String();
                $state['tables'][$index] = $row;

                return [$state, $row];
            }

            return [$state, null];
        });
    }

    public function delete(int $id): bool
    {
        return $this->mutateState(function (array $state) use ($id): array {
            $originalCount = count($state['tables']);
            $state['tables'] = array_values(array_filter(
                $state['tables'],
                static fn (array $row): bool => (int) $row['id'] !== $id
            ));

            return [$state, count($state['tables']) < $originalCount];
        });
    }

    /**
     * @return array{
     *   total_tables: int,
     *   total_seats: int,
     *   by_status: array<string, array{tables: int, seats: int}>
     * }
     */
    public function summary(): array
    {
        $summary = [
            'total_tables' => 0,
            'total_seats' => 0,
            'by_status' => [
                'available' => ['tables' => 0, 'seats' => 0],
                'reserved' => ['tables' => 0, 'seats' => 0],
                'occupied' => ['tables' => 0, 'seats' => 0],
            ],
        ];

        $state = $this->readState();
        foreach ($state['tables'] as $row) {
            $status = (string) $row['status'];
            $seats = (int) $row['seating_capacity'];

            $summary['total_tables']++;
            $summary['total_seats'] += $seats;

            if (isset($summary['by_status'][$status])) {
                $summary['by_status'][$status]['tables']++;
                $summary['by_status'][$status]['seats'] += $seats;
            }
        }

        return $summary;
    }

    /**
     * @return array<int, string>
     */
    public function distinctSections(): array
    {
        $state = $this->readState();
        $sections = [];
        foreach ($state['tables'] as $row) {
            $section = trim((string) ($row['section'] ?? ''));
            if ($section !== '') {
                $sections[mb_strtolower($section)] = $section;
            }
        }

        $values = array_values($sections);
        natcasesort($values);

        return array_values($values);
    }

    /**
     * @return array<int, int>
     */
    public function distinctCapacities(): array
    {
        $state = $this->readState();
        $capacities = [];
        foreach ($state['tables'] as $row) {
            $cap = (int) $row['seating_capacity'];
            if ($cap > 0) {
                $capacities[$cap] = $cap;
            }
        }

        sort($capacities, SORT_NUMERIC);

        return array_values($capacities);
    }

    /**
     * @return array<int, string>
     */
    public function sectionSuggestions(): array
    {
        return array_values(array_unique(array_merge(
            self::PRESET_SECTIONS,
            $this->distinctSections()
        )));
    }

    /**
     * @return array{next_id: int, seeded: bool, tables: array<int, array<string, mixed>>}
     */
    private function readState(): array
    {
        if (!is_file($this->filePath)) {
            return $this->mutateState(static fn (array $state): array => [$state, $state]);
        }

        $fp = fopen($this->filePath, 'rb');
        if ($fp === false) {
            throw new RuntimeException('Unable to open table storage file for reading.');
        }

        try {
            flock($fp, LOCK_SH);
            $raw = stream_get_contents($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }

        $state = $this->decodeState($raw !== false ? $raw : '');
        if ($this->seedIfFresh && !$state['seeded'] && $state['tables'] === []) {
            return $this->mutateState(static fn (array $freshState): array => [$freshState, $freshState]);
        }

        return $state;
    }

    /**
     * @template T
     * @param  callable(array{next_id: int, seeded: bool, tables: array<int, array<string, mixed>>}): array{0: array{next_id: int, seeded: bool, tables: array<int, array<string, mixed>>}, 1: T}  $callback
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
            throw new RuntimeException('Unable to open table storage file for writing.');
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                throw new RuntimeException('Unable to acquire lock on table storage file.');
            }

            rewind($fp);
            $raw = stream_get_contents($fp);
            $state = $this->decodeState($raw !== false ? $raw : '');

            if ($this->seedIfFresh && !$state['seeded'] && $state['tables'] === []) {
                $state = $this->initialSeedState();
            }

            [$newState, $result] = $callback($state);

            $encoded = json_encode($newState, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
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
     * @return array{next_id: int, seeded: bool, tables: array<int, array<string, mixed>>}
     */
    private function decodeState(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [
                'next_id' => 1,
                'seeded' => false,
                'tables' => [],
            ];
        }

        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Table storage file contains invalid JSON.');
        }

        $tables = is_array($decoded['tables'] ?? null) ? array_values($decoded['tables']) : [];
        $maxId = 0;
        foreach ($tables as $row) {
            $maxId = max($maxId, (int) ($row['id'] ?? 0));
        }

        return [
            'next_id' => max($maxId + 1, (int) ($decoded['next_id'] ?? 1)),
            'seeded' => (bool) ($decoded['seeded'] ?? false),
            'tables' => $tables,
        ];
    }

    /**
     * @return array{next_id: int, seeded: bool, tables: array<int, array<string, mixed>>}
     */
    private function initialSeedState(): array
    {
        $now = now()->toIso8601String();
        $samples = [
            ['T-01', 2, 'Window', 'available', 'Intimate bistro window table overlooking the street'],
            ['T-02', 2, 'Window', 'occupied', 'High-demand corner daylight table'],
            ['T-03', 4, 'Main Dining', 'available', 'Center floor square table'],
            ['T-04', 4, 'Main Dining', 'reserved', 'Reserved for 7:30 PM anniversary dinner'],
            ['T-05', 4, 'Main Dining', 'occupied', 'Booth seating near the open kitchen'],
            ['T-06', 6, 'Main Dining', 'available', 'Large oak dining table for family groups'],
            ['P-01', 2, 'Patio', 'available', 'Covered outdoor terrace seating with heater'],
            ['P-02', 4, 'Patio', 'reserved', 'Garden pergola table'],
            ['B-01', 2, 'Bar', 'occupied', 'High-top lounge table beside cocktail counter'],
            ['VIP-1', 8, 'Private Room', 'reserved', 'Private alcove with curtain partition'],
            ['R-01', 6, 'Rooftop', 'available', 'Panoramic skyline corner lounge table'],
            ['G-01', 10, 'Garden', 'available', 'Banquet long table for large celebrations'],
        ];

        $tables = [];
        $id = 1;
        foreach ($samples as $sample) {
            $tables[] = [
                'id' => $id++,
                'table_number' => $sample[0],
                'seating_capacity' => $sample[1],
                'section' => $sample[2],
                'status' => $sample[3],
                'notes' => $sample[4],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return [
            'next_id' => $id,
            'seeded' => true,
            'tables' => $tables,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $tables
     */
    private function containsTableNumber(array $tables, string $tableNumber, ?int $excludeId = null): bool
    {
        $normalized = mb_strtolower(trim($tableNumber));
        foreach ($tables as $row) {
            if ($excludeId !== null && (int) $row['id'] === $excludeId) {
                continue;
            }
            if (mb_strtolower(trim((string) $row['table_number'])) === $normalized) {
                return true;
            }
        }

        return false;
    }

    private static function statusOrder(string $status): int
    {
        return match ($status) {
            'available' => 1,
            'reserved' => 2,
            'occupied' => 3,
            default => 4,
        };
    }
}
