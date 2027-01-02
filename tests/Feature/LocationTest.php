<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use Database\Seeders\LocationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    private function api(string $method, string $uri, array $data = [], ?string $token = null): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();

        $headers = $token === null ? [] : ['Authorization' => 'Bearer '.$token];

        return $this->json($method, $uri, $data, $headers);
    }

    private function tokenFor(User $user): string
    {
        return $this->api('POST', '/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('data.access_token');
    }

    private function createLocation(string $name = 'Ruang Kuliah A-101'): Location
    {
        return Location::create([
            'name' => $name,
            'building' => 'Gedung A',
            'floor' => '1',
            'room' => 'A-101',
            'capacity' => 40,
        ]);
    }

    public function test_index_returns_paginated_locations(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            Location::create([
                'name' => 'Ruang '.$index,
                'building' => 'Gedung A',
                'floor' => (string) (($index % 3) + 1),
                'room' => 'A-'.$index,
                'capacity' => 20 + $index,
            ]);
        }

        $this->api('GET', '/api/v1/locations', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonStructure([
                'data' => [
                    ['id', 'name', 'building', 'floor', 'room', 'capacity', 'created_at', 'updated_at'],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_all_roles_can_view_locations(): void
    {
        $location = $this->createLocation();

        $users = [
            User::factory()->mahasiswa()->create(),
            User::factory()->petugas()->create(),
            User::factory()->admin()->create(),
        ];

        foreach ($users as $user) {
            $token = $this->tokenFor($user);

            $this->api('GET', '/api/v1/locations', token: $token)
                ->assertOk()
                ->assertJsonPath('meta.total', 1);

            $this->api('GET', "/api/v1/locations/{$location->id}", token: $token)
                ->assertOk()
                ->assertJsonPath('data.id', $location->id)
                ->assertJsonPath('data.name', 'Ruang Kuliah A-101')
                ->assertJsonPath('data.building', 'Gedung A')
                ->assertJsonPath('data.floor', '1')
                ->assertJsonPath('data.room', 'A-101')
                ->assertJsonPath('data.capacity', 40);
        }
    }

    public function test_admin_can_create_location_with_201_status(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        $this->api('POST', '/api/v1/locations', [
            'name' => 'Laboratorium Kimia',
            'building' => 'Gedung B',
            'floor' => '2',
            'room' => 'B-204',
            'capacity' => 25,
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Laboratorium Kimia')
            ->assertJsonPath('data.building', 'Gedung B')
            ->assertJsonPath('data.floor', '2')
            ->assertJsonPath('data.room', 'B-204')
            ->assertJsonPath('data.capacity', 25);

        $this->assertDatabaseHas('locations', [
            'name' => 'Laboratorium Kimia',
            'building' => 'Gedung B',
            'floor' => '2',
            'room' => 'B-204',
            'capacity' => 25,
        ]);
    }

    public function test_store_allows_null_capacity_and_validates_input(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        $this->api('POST', '/api/v1/locations', [
            'name' => 'Gudang',
            'building' => 'Gedung D',
            'floor' => '1',
            'room' => 'D-001',
            'capacity' => null,
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.capacity', null);

        $this->api('POST', '/api/v1/locations', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'building', 'floor', 'room']);

        $this->api('POST', '/api/v1/locations', [
            'name' => 'Ruang',
            'building' => 'Gedung A',
            'floor' => '1',
            'room' => 'A-1',
            'capacity' => 0,
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['capacity']);
    }

    public function test_put_requires_complete_payload_and_replaces_location(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $location = $this->createLocation();

        $this->api('PUT', "/api/v1/locations/{$location->id}", [
            'name' => 'Ruang Baru',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['building', 'floor', 'room', 'capacity']);

        $this->api('PUT', "/api/v1/locations/{$location->id}", [
            'name' => 'Ruang Baru',
            'building' => 'Gedung B',
            'floor' => '3',
            'room' => 'B-301',
            'capacity' => 50,
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.name', 'Ruang Baru')
            ->assertJsonPath('data.building', 'Gedung B')
            ->assertJsonPath('data.floor', '3')
            ->assertJsonPath('data.room', 'B-301')
            ->assertJsonPath('data.capacity', 50);

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
            'name' => 'Ruang Baru',
            'building' => 'Gedung B',
            'floor' => '3',
            'room' => 'B-301',
            'capacity' => 50,
        ]);
    }

    public function test_patch_updates_only_the_provided_fields(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $location = $this->createLocation();

        $this->api('PATCH', "/api/v1/locations/{$location->id}", [
            'floor' => '2',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.name', 'Ruang Kuliah A-101')
            ->assertJsonPath('data.building', 'Gedung A')
            ->assertJsonPath('data.floor', '2')
            ->assertJsonPath('data.room', 'A-101')
            ->assertJsonPath('data.capacity', 40);

        $this->api('PATCH', "/api/v1/locations/{$location->id}", [
            'capacity' => null,
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.capacity', null)
            ->assertJsonPath('data.name', 'Ruang Kuliah A-101');
    }

    public function test_admin_can_soft_delete_location_and_it_is_hidden_from_reads(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $location = $this->createLocation();

        $this->api('DELETE', "/api/v1/locations/{$location->id}", token: $token)
            ->assertNoContent();

        $this->assertSoftDeleted('locations', ['id' => $location->id]);

        $this->api('GET', "/api/v1/locations/{$location->id}", token: $token)
            ->assertNotFound();

        $this->api('GET', '/api/v1/locations', token: $token)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_non_admin_roles_cannot_modify_locations_and_guest_is_unauthenticated(): void
    {
        $location = $this->createLocation();
        $payload = [
            'name' => 'Ruang Diubah',
            'building' => 'Gedung B',
            'floor' => '2',
            'room' => 'B-202',
            'capacity' => 30,
        ];

        foreach ([User::factory()->mahasiswa()->create(), User::factory()->petugas()->create()] as $user) {
            $token = $this->tokenFor($user);

            $this->api('POST', '/api/v1/locations', $payload, $token)->assertForbidden();
            $this->api('PUT', "/api/v1/locations/{$location->id}", $payload, $token)->assertForbidden();
            $this->api('PATCH', "/api/v1/locations/{$location->id}", ['floor' => '2'], $token)->assertForbidden();
            $this->api('DELETE', "/api/v1/locations/{$location->id}", token: $token)->assertForbidden();
        }

        $this->api('GET', '/api/v1/locations')->assertUnauthorized();
        $this->api('POST', '/api/v1/locations', $payload)->assertUnauthorized();
    }

    public function test_location_seeder_is_idempotent_and_restores_soft_deleted_locations(): void
    {
        $this->seed(LocationSeeder::class);
        $this->seed(LocationSeeder::class);

        $this->assertDatabaseCount('locations', 6);

        $location = Location::where('name', 'Ruang Kuliah A-101')->firstOrFail();
        $location->delete();

        $this->seed(LocationSeeder::class);

        $this->assertNotSoftDeleted('locations', ['id' => $location->id]);
        $this->assertDatabaseCount('locations', 6);
    }
}