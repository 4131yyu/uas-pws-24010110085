<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CategoryTest extends TestCase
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

    public function test_index_returns_paginated_categories(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        foreach (range(1, 16) as $index) {
            Category::create([
                'name' => 'Kategori '.$index,
                'description' => 'Deskripsi kategori '.$index,
            ]);
        }

        $this->api('GET', '/api/v1/categories', token: $token)
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonStructure([
                'data' => [
                    ['id', 'name', 'description', 'created_at', 'updated_at'],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ]);
    }

    public function test_show_returns_a_single_category(): void
    {
        $token = $this->tokenFor(User::factory()->petugas()->create());
        $category = Category::create([
            'name' => 'Elektronik',
            'description' => 'Perangkat elektronik.',
        ]);

        $this->api('GET', "/api/v1/categories/{$category->id}", token: $token)
            ->assertOk()
            ->assertJsonPath('data.id', $category->id)
            ->assertJsonPath('data.name', 'Elektronik')
            ->assertJsonPath('data.description', 'Perangkat elektronik.');
    }

    public function test_store_creates_a_category_with_201_status(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());

        $this->api('POST', '/api/v1/categories', [
            'name' => 'Laboratorium',
            'description' => 'Peralatan laboratorium.',
        ], $token)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Laboratorium')
            ->assertJsonPath('data.description', 'Peralatan laboratorium.');

        $this->assertDatabaseHas('categories', [
            'name' => 'Laboratorium',
            'description' => 'Peralatan laboratorium.',
        ]);
    }

    public function test_store_validation_rejects_missing_or_duplicate_name(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        Category::create(['name' => 'Elektronik']);

        $this->api('POST', '/api/v1/categories', [], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->api('POST', '/api/v1/categories', ['name' => 'Elektronik'], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_put_requires_complete_payload_and_replaces_category(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $category = Category::create([
            'name' => 'Elektronik',
            'description' => 'Deskripsi lama',
        ]);

        $this->api('PUT', "/api/v1/categories/{$category->id}", [
            'name' => 'Elektronik Baru',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['description']);

        $this->api('PUT', "/api/v1/categories/{$category->id}", [
            'name' => 'Elektronik Baru',
            'description' => 'Deskripsi baru',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.name', 'Elektronik Baru')
            ->assertJsonPath('data.description', 'Deskripsi baru');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Elektronik Baru',
            'description' => 'Deskripsi baru',
        ]);
    }

    public function test_patch_updates_only_the_provided_fields(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $category = Category::create([
            'name' => 'Elektronik',
            'description' => 'Deskripsi lama',
        ]);

        $this->api('PATCH', "/api/v1/categories/{$category->id}", [
            'description' => 'Deskripsi baru',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.name', 'Elektronik')
            ->assertJsonPath('data.description', 'Deskripsi baru');

        $this->api('PATCH', "/api/v1/categories/{$category->id}", [
            'name' => 'Elektronik Terbaru',
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.name', 'Elektronik Terbaru')
            ->assertJsonPath('data.description', 'Deskripsi baru');

        $this->api('PATCH', "/api/v1/categories/{$category->id}", [
            'description' => null,
        ], $token)
            ->assertOk()
            ->assertJsonPath('data.description', null);
    }

    public function test_update_rejects_duplicate_name_but_allows_its_own_name(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $category = Category::create([
            'name' => 'Elektronik',
            'description' => 'Deskripsi',
        ]);
        Category::create([
            'name' => 'Furnitur',
            'description' => 'Deskripsi',
        ]);

        $this->api('PATCH', "/api/v1/categories/{$category->id}", [
            'name' => 'Elektronik',
        ], $token)->assertOk();

        $this->api('PUT', "/api/v1/categories/{$category->id}", [
            'name' => 'Furnitur',
            'description' => 'Deskripsi',
        ], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_destroy_soft_deletes_category_and_hides_it_from_reads(): void
    {
        $token = $this->tokenFor(User::factory()->admin()->create());
        $category = Category::create([
            'name' => 'Elektronik',
            'description' => 'Perangkat elektronik.',
        ]);

        $this->api('DELETE', "/api/v1/categories/{$category->id}", token: $token)
            ->assertNoContent();

        $this->assertSoftDeleted('categories', ['id' => $category->id]);

        $this->api('GET', "/api/v1/categories/{$category->id}", token: $token)
            ->assertNotFound();

        $this->api('GET', '/api/v1/categories', token: $token)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_mahasiswa_is_forbidden_and_guest_is_unauthenticated(): void
    {
        $token = $this->tokenFor(User::factory()->mahasiswa()->create());
        $category = Category::create(['name' => 'Elektronik']);

        $this->api('GET', '/api/v1/categories', token: $token)->assertForbidden();
        $this->api('GET', "/api/v1/categories/{$category->id}", token: $token)->assertForbidden();
        $this->api('POST', '/api/v1/categories', ['name' => 'Baru'], $token)->assertForbidden();
        $this->api('PUT', "/api/v1/categories/{$category->id}", [
            'name' => 'Baru',
            'description' => 'Deskripsi',
        ], $token)->assertForbidden();
        $this->api('PATCH', "/api/v1/categories/{$category->id}", ['name' => 'Baru'], $token)->assertForbidden();
        $this->api('DELETE', "/api/v1/categories/{$category->id}", token: $token)->assertForbidden();

        $this->api('GET', '/api/v1/categories')->assertUnauthorized();
    }

    public function test_category_seeder_is_idempotent_and_restores_soft_deleted_categories(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $this->assertDatabaseCount('categories', 5);

        $category = Category::where('name', 'Elektronik')->firstOrFail();
        $category->delete();

        $this->seed(CategorySeeder::class);

        $this->assertNotSoftDeleted('categories', ['id' => $category->id]);
        $this->assertDatabaseCount('categories', 5);
    }
}
