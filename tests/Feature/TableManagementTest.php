<?php

namespace Tests\Feature;

use App\Services\TableStore;
use Tests\TestCase;

class TableManagementTest extends TestCase
{
    public function test_index_loads_with_seeded_tables_and_filters(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Restaurant Tables')
            ->assertSee('T-01')
            ->assertSee('VIP-1');

        $this->get('/?status=reserved')
            ->assertStatus(200)
            ->assertSee('T-04')
            ->assertSee('P-02')
            ->assertSee('VIP-1')
            ->assertDontSee('T-01');

        $this->get('/?capacity=4&capacity_mode=exact')
            ->assertStatus(200)
            ->assertSee('T-03')
            ->assertDontSee('T-01')
            ->assertDontSee('VIP-1');

        $this->get('/?capacity=4&capacity_mode=min')
            ->assertStatus(200)
            ->assertSee('T-03')
            ->assertSee('VIP-1')
            ->assertDontSee('T-01');
    }

    public function test_create_validation_enforces_unique_table_number_and_positive_capacity(): void
    {
        $this->get('/tables/create')->assertStatus(200)->assertSee('Add Restaurant Table');

        $this->post('/tables', [
            'table_number' => 't-01',
            'seating_capacity' => '0',
            'section' => 'Patio',
            'status' => 'available',
        ])->assertSessionHasErrors(['table_number', 'seating_capacity']);

        $this->post('/tables', [
            'table_number' => 'NEW-1',
            'seating_capacity' => '-3',
            'section' => '',
            'status' => 'invalid-status',
        ])->assertSessionHasErrors(['seating_capacity', 'section', 'status']);

        $this->post('/tables', [
            'table_number' => 'NEW-2',
            'seating_capacity' => '2.5',
            'section' => 'Patio',
            'status' => 'available',
        ])->assertSessionHasErrors(['seating_capacity']);
    }

    public function test_full_crud_lifecycle_without_database(): void
    {
        // Create
        $createResponse = $this->post('/tables', [
            'table_number' => 'PAT-9',
            'seating_capacity' => '6',
            'section' => 'Patio',
            'status' => 'reserved',
            'notes' => 'Corner garden seating',
        ]);

        $store = $this->app->make(TableStore::class);
        $created = collect($store->all())->firstWhere('table_number', 'PAT-9');
        $this->assertNotNull($created);

        $createResponse->assertRedirect('/tables/' . $created['id']);

        // View
        $this->get('/tables/' . $created['id'])
            ->assertStatus(200)
            ->assertSee('Table PAT-9')
            ->assertSee('Patio')
            ->assertSee('Corner garden seating');

        // Quick status update
        $this->patch('/tables/' . $created['id'] . '/status', [
            'status' => 'available',
            'redirect_to' => '/tables/' . $created['id'],
        ])->assertRedirect('/tables/' . $created['id']);

        $this->assertSame('available', $store->find((int) $created['id'])['status']);

        // Open-redirect guard on status update
        $this->patch('/tables/' . $created['id'] . '/status', [
            'status' => 'reserved',
            'redirect_to' => 'https://evil.example/phish',
        ])->assertRedirect('/');

        // Edit page & update (keeping own table number succeeds, colliding fails)
        $this->get('/tables/' . $created['id'] . '/edit')->assertStatus(200);

        $this->put('/tables/' . $created['id'], [
            'table_number' => 'T-01',
            'seating_capacity' => '8',
            'section' => 'Patio',
            'status' => 'occupied',
        ])->assertSessionHasErrors(['table_number']);

        $this->put('/tables/' . $created['id'], [
            'table_number' => 'PAT-9',
            'seating_capacity' => '8',
            'section' => 'Rooftop',
            'status' => 'occupied',
            'notes' => 'Updated seating',
        ])->assertRedirect('/tables/' . $created['id']);

        $updated = $store->find((int) $created['id']);
        $this->assertSame(8, $updated['seating_capacity']);
        $this->assertSame('Rooftop', $updated['section']);
        $this->assertSame('occupied', $updated['status']);

        // Delete confirmation page & destroy
        $this->get('/tables/' . $created['id'] . '/delete')
            ->assertStatus(200)
            ->assertSee('Are you sure you want to delete Table PAT-9?');

        $this->delete('/tables/' . $created['id'])->assertRedirect('/');
        $this->assertNull($store->find((int) $created['id']));

        // Missing ID returns 404
        $this->get('/tables/999999')->assertStatus(404);
    }
}
