<?php

namespace Tests\Feature;

use App\Services\BillStore;
use App\Services\TableStore;
use Tests\TestCase;

class ReservationBillTest extends TestCase
{
    public function test_reserving_an_available_table_marks_it_reserved_and_generates_customer_bill(): void
    {
        $tableStore = $this->app->make(TableStore::class);
        $availableTable = collect($tableStore->all(['status' => 'available']))->first();
        $this->assertNotNull($availableTable);

        $this->get('/tables/' . $availableTable['id'] . '/reserve')
            ->assertStatus(200)
            ->assertSee('Reserve Table &amp; Generate Bill', false)
            ->assertSee($availableTable['table_number']);

        $response = $this->post('/reserve', [
            'booking_type' => 'reservation',
            'table_id' => $availableTable['id'],
            'customer_name' => 'Neha Verma',
            'customer_phone' => '+91 98111 22334',
            'customer_email' => 'neha@example.com',
            'party_size' => $availableTable['seating_capacity'],
            'reservation_at' => '2026-11-27T20:00',
            'notes' => 'Corner window setup',
            'items' => [
                ['name' => 'Reservation Deposit', 'quantity' => 1, 'unit_price' => 500],
                ['name' => 'Dinner Platter', 'quantity' => 2, 'unit_price' => 300],
            ],
            'discount' => 100,
            'tax_rate' => 5,
            'payment_status' => 'advance_paid',
        ]);

        $billStore = $this->app->make(BillStore::class);
        $bills = $billStore->all();
        $this->assertCount(1, $bills);

        $bill = $bills[0];
        $this->assertSame('BILL-0001', $bill['bill_number']);
        $this->assertSame('Neha Verma', $bill['customer_name']);
        $this->assertSame(1100.0, $bill['subtotal']);
        $this->assertSame(1050.0, $bill['total']);

        $response->assertRedirect('/bills/' . $bill['id']);

        $updatedTable = $tableStore->find((int) $availableTable['id']);
        $this->assertSame('reserved', $updatedTable['status']);

        $this->get('/bills/' . $bill['id'])
            ->assertStatus(200)
            ->assertSee('BILL-0001')
            ->assertSee('Neha Verma')
            ->assertSee('+91 98111 22334')
            ->assertSee('Reservation Deposit')
            ->assertSee('1,050.00');

        $this->get('/bills')
            ->assertStatus(200)
            ->assertSee('BILL-0001')
            ->assertSee('Neha Verma')
            ->assertSee($availableTable['table_number']);
    }

    public function test_reservation_validation_prevents_double_booking_and_over_capacity(): void
    {
        $tableStore = $this->app->make(TableStore::class);
        $reservedTable = collect($tableStore->all(['status' => 'reserved']))->first();
        $availableTwoTop = collect($tableStore->all(['status' => 'available', 'capacity' => 2, 'capacity_mode' => 'exact']))->first();
        $this->assertNotNull($reservedTable);
        $this->assertNotNull($availableTwoTop);

        // Cannot reserve a table that is not available
        $this->post('/reserve', [
            'booking_type' => 'reservation',
            'table_id' => $reservedTable['id'],
            'customer_name' => 'Test Guest',
            'customer_phone' => '9876543210',
            'party_size' => 2,
            'reservation_at' => '2026-11-27T19:00',
            'items' => [['name' => 'Charge', 'quantity' => 1, 'unit_price' => 100]],
            'payment_status' => 'pending',
        ])->assertSessionHasErrors(['table_id']);

        // Cannot exceed table seating capacity or discount > subtotal
        $this->post('/reserve', [
            'booking_type' => 'reservation',
            'table_id' => $availableTwoTop['id'],
            'customer_name' => 'Test Guest',
            'customer_phone' => '9876543210',
            'party_size' => 5,
            'reservation_at' => '2026-11-27T19:00',
            'items' => [['name' => 'Charge', 'quantity' => 1, 'unit_price' => 100]],
            'discount' => 200,
            'payment_status' => 'pending',
        ])->assertSessionHasErrors(['party_size', 'discount']);
    }

    public function test_direct_bill_payment_update_and_delete_with_table_release(): void
    {
        $tableStore = $this->app->make(TableStore::class);
        $occupied = collect($tableStore->all(['status' => 'occupied']))->first();
        $this->assertNotNull($occupied);

        $this->post('/bills', [
            'booking_type' => 'billing',
            'table_id' => $occupied['id'],
            'customer_name' => 'Rohan Mehta',
            'customer_phone' => '9123456789',
            'party_size' => 2,
            'items' => [['name' => 'Lunch Combo', 'quantity' => 2, 'unit_price' => 400]],
            'tax_rate' => 5,
            'payment_status' => 'pending',
        ])->assertRedirect('/bills/1');

        $this->patch('/bills/1/payment', [
            'payment_status' => 'paid',
            'redirect_to' => '/bills/1',
        ])->assertRedirect('/bills/1');

        $billStore = $this->app->make(BillStore::class);
        $this->assertSame('paid', $billStore->find(1)['payment_status']);

        $this->get('/bills?payment_status=paid&search=Rohan')
            ->assertStatus(200)
            ->assertSee('BILL-0001')
            ->assertSee('Rohan Mehta');

        $this->delete('/bills/1', ['release_table' => '1'])
            ->assertRedirect('/bills');

        $this->assertNull($billStore->find(1));
        $this->assertSame('available', $tableStore->find((int) $occupied['id'])['status']);
        $this->get('/bills/999')->assertStatus(404);
    }
}
