<?php

namespace Tests\Feature\Courier;

use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_results(): void
    {
        Courier::factory()->count(20)->create();

        $response = $this->getJson('/api/couriers?per_page=10');

        $response->assertOk()
            ->assertJsonStructure([
                'data',
                'links',
                'current_page',
                'per_page',
                'total',
            ])
            ->assertJsonPath('per_page', 10)
            ->assertJsonPath('total', 20)
            ->assertJsonCount(10, 'data');
    }

    public function test_index_sorts_by_name_by_default(): void
    {
        Courier::factory()->create(['name' => 'Zara']);
        Courier::factory()->create(['name' => 'Andi']);
        Courier::factory()->create(['name' => 'Budi']);

        $response = $this->getJson('/api/couriers');

        $response->assertOk();

        $names = collect($response->json('data'))->pluck('name')->all();

        $this->assertSame(['Andi', 'Budi', 'Zara'], $names);
    }

    public function test_index_can_sort_by_registered_at(): void
    {
        $older = Courier::factory()->create([
            'name' => 'Older Courier',
            'created_at' => now()->subDays(2),
        ]);

        $newer = Courier::factory()->create([
            'name' => 'Newer Courier',
            'created_at' => now()->subDay(),
        ]);

        $response = $this->getJson('/api/couriers?sort=registered_at&direction=desc');

        $response->assertOk();

        $names = collect($response->json('data'))->pluck('name')->all();

        $this->assertSame([$newer->name, $older->name], $names);
    }

    public function test_index_can_search_by_multiple_tokens(): void
    {
        Courier::factory()->create(['name' => 'Budiono Hadi Agung']);
        Courier::factory()->create(['name' => 'John Doe']);

        $response = $this->getJson('/api/couriers?search=budi+agung');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Budiono Hadi Agung');
    }

    public function test_index_can_filter_by_level(): void
    {
        Courier::factory()->create(['name' => 'Level 2', 'level' => 2]);
        Courier::factory()->create(['name' => 'Level 3', 'level' => 3]);
        Courier::factory()->create(['name' => 'Level 5', 'level' => 5]);

        $response = $this->getJson('/api/couriers?level=2,3');

        $response->assertOk()
            ->assertJsonCount(2, 'data');

        $levels = collect($response->json('data'))->pluck('level')->sort()->values()->all();

        $this->assertSame([2, 3], $levels);
    }

    public function test_show_returns_courier_data(): void
    {
        $courier = Courier::factory()->create();

        $response = $this->getJson('/api/couriers/'.$courier->id);

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $courier->id,
                'name' => $courier->name,
                'phone' => $courier->phone,
                'email' => $courier->email,
                'level' => $courier->level,
                'is_active' => $courier->is_active,
                'notes' => $courier->notes,
            ]);
    }

    public function test_store_creates_courier_in_database(): void
    {
        $payload = [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'email' => 'budi@example.com',
            'level' => 3,
            'is_active' => true,
            'notes' => 'Kurir aktif',
        ];

        $response = $this->postJson('/api/couriers', $payload);

        $response->assertCreated()
            ->assertJsonFragment([
                'name' => 'Budi Santoso',
                'level' => 3,
            ]);

        $this->assertDatabaseHas('couriers', [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'email' => 'budi@example.com',
            'level' => 3,
        ]);
    }

    public function test_store_validates_input(): void
    {
        $response = $this->postJson('/api/couriers', [
            'name' => '',
            'phone' => '',
            'level' => 6,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone', 'level']);
    }

    public function test_update_persists_changes_in_database(): void
    {
        $courier = Courier::factory()->create([
            'name' => 'Old Name',
            'level' => 2,
        ]);

        $response = $this->putJson('/api/couriers/'.$courier->id, [
            'name' => 'New Name',
            'level' => 4,
        ]);

        $response->assertOk()
            ->assertJsonFragment([
                'name' => 'New Name',
                'level' => 4,
            ]);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'name' => 'New Name',
            'level' => 4,
        ]);
    }

    public function test_update_rejects_duplicate_email(): void
    {
        Courier::factory()->create(['email' => 'taken@example.com']);
        $courier = Courier::factory()->create(['email' => 'mine@example.com']);

        $response = $this->putJson('/api/couriers/'.$courier->id, [
            'email' => 'taken@example.com',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_destroy_removes_courier_from_database(): void
    {
        $courier = Courier::factory()->create();

        $response = $this->deleteJson('/api/couriers/'.$courier->id);

        $response->assertNoContent();

        $this->assertDatabaseMissing('couriers', [
            'id' => $courier->id,
        ]);
    }
}
