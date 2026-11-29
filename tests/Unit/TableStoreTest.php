<?php

namespace Tests\Unit;

use App\Exceptions\DuplicateTableNumberException;
use App\Services\TableStore;
use PHPUnit\Framework\TestCase;

class TableStoreTest extends TestCase
{
    private string $tempFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'table_store_unit_' . uniqid('', true) . '.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->tempFile)) {
            @unlink($this->tempFile);
        }
        parent::tearDown();
    }

    public function test_initial_seed_is_idempotent_after_deletions(): void
    {
        $store = new TableStore($this->tempFile, true);
        $initial = $store->all();
        $this->assertCount(12, $initial);

        foreach ($initial as $table) {
            $this->assertTrue($store->delete((int) $table['id']));
        }

        $this->assertCount(0, $store->all());
        $reloaded = new TableStore($this->tempFile, true);
        $this->assertCount(0, $reloaded->all());
    }

    public function test_natural_sorting_and_duplicate_guards(): void
    {
        $store = new TableStore($this->tempFile, false);
        $t10 = $store->create([
            'table_number' => 'T-10',
            'seating_capacity' => 6,
            'section' => 'Main Dining',
            'status' => 'available',
            'notes' => '',
        ]);
        $t2 = $store->create([
            'table_number' => 'T-2',
            'seating_capacity' => 2,
            'section' => 'Patio',
            'status' => 'reserved',
            'notes' => '',
        ]);

        $numbers = array_column($store->all(), 'table_number');
        $this->assertSame(['T-2', 'T-10'], $numbers);

        $this->expectException(DuplicateTableNumberException::class);
        $store->create([
            'table_number' => ' t-2 ',
            'seating_capacity' => 4,
            'section' => 'Bar',
            'status' => 'available',
            'notes' => '',
        ]);
    }

    public function test_filtering_and_summary_counts(): void
    {
        $store = new TableStore($this->tempFile, false);
        $store->create(['table_number' => 'A1', 'seating_capacity' => 2, 'section' => 'Patio', 'status' => 'available']);
        $store->create(['table_number' => 'A2', 'seating_capacity' => 4, 'section' => 'Patio', 'status' => 'reserved']);
        $store->create(['table_number' => 'A3', 'seating_capacity' => 8, 'section' => 'VIP', 'status' => 'occupied']);

        $this->assertCount(1, $store->all(['status' => 'reserved']));
        $this->assertCount(1, $store->all(['capacity' => 4, 'capacity_mode' => 'exact']));
        $this->assertCount(2, $store->all(['capacity' => 4, 'capacity_mode' => 'min']));

        $summary = $store->summary();
        $this->assertSame(3, $summary['total_tables']);
        $this->assertSame(14, $summary['total_seats']);
        $this->assertSame(1, $summary['by_status']['occupied']['tables']);
        $this->assertSame(8, $summary['by_status']['occupied']['seats']);
    }
}
