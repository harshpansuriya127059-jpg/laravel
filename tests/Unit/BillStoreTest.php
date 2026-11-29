<?php

namespace Tests\Unit;

use App\Services\BillStore;
use PHPUnit\Framework\TestCase;

class BillStoreTest extends TestCase
{
    private string $tempFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bill_store_unit_' . uniqid('', true) . '.json';
    }

    protected function tearDown(): void
    {
        if (is_file($this->tempFile)) {
            @unlink($this->tempFile);
        }
        parent::tearDown();
    }

    public function test_creates_calculates_totals_and_updates_payment_status(): void
    {
        $store = new BillStore($this->tempFile);
        $table = [
            'id' => 3,
            'table_number' => 'T-03',
            'section' => 'Main Dining',
            'seating_capacity' => 4,
        ];

        $bill = $store->create($table, [
            'booking_type' => 'reservation',
            'customer_name' => 'Aarav Patel',
            'customer_phone' => '9876543210',
            'customer_email' => 'aarav@example.com',
            'party_size' => 4,
            'reservation_at' => '2026-11-27T19:30',
            'notes' => 'Birthday dinner',
            'items' => [
                ['name' => 'Table Reservation Charge', 'quantity' => 1, 'unit_price' => 500],
                ['name' => 'Main Course Meal', 'quantity' => 2, 'unit_price' => 550],
            ],
            'discount' => 100,
            'tax_rate' => 5,
            'payment_status' => 'advance_paid',
        ]);

        $this->assertSame('BILL-0001', $bill['bill_number']);
        $this->assertSame(1600.0, $bill['subtotal']);
        $this->assertSame(100.0, $bill['discount']);
        $this->assertSame(75.0, $bill['tax_amount']);
        $this->assertSame(1575.0, $bill['total']);
        $this->assertSame('advance_paid', $bill['payment_status']);

        $updated = $store->updatePaymentStatus((int) $bill['id'], 'paid');
        $this->assertSame('paid', $updated['payment_status']);

        $summary = $store->summary();
        $this->assertSame(1, $summary['total_bills']);
        $this->assertSame(1575.0, $summary['paid_amount']);
        $this->assertSame(0.0, $summary['pending_amount']);
    }

    public function test_filters_by_payment_status_table_and_search(): void
    {
        $store = new BillStore($this->tempFile);
        $store->create(
            ['id' => 1, 'table_number' => 'T-01', 'section' => 'Window', 'seating_capacity' => 2],
            [
                'customer_name' => 'Priya Singh',
                'customer_phone' => '9998887776',
                'party_size' => 2,
                'items' => [['name' => 'Starter Platter', 'quantity' => 1, 'unit_price' => 450]],
                'tax_rate' => 0,
                'payment_status' => 'pending',
            ]
        );
        $store->create(
            ['id' => 2, 'table_number' => 'P-01', 'section' => 'Patio', 'seating_capacity' => 4],
            [
                'customer_name' => 'Vikram Rao',
                'customer_phone' => '8887776665',
                'party_size' => 3,
                'items' => [['name' => 'Mocktails', 'quantity' => 3, 'unit_price' => 150]],
                'tax_rate' => 0,
                'payment_status' => 'paid',
            ]
        );

        $this->assertCount(1, $store->all(['payment_status' => 'pending']));
        $this->assertCount(1, $store->all(['table_id' => 2]));
        $this->assertCount(1, $store->all(['search' => 'Priya']));
        $this->assertCount(1, $store->all(['search' => 'Mocktails']));
    }
}
