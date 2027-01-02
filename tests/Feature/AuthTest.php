<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function api(string $method, string $uri, array $data = [], ?string $token = null): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();

        $headers = $token === null ? [] : ['Authorization' => 'Bearer '.$token];

        return $this->json($method, $uri, $data, $headers);
    }

    private function login(User $user, string $password = 'password'): TestResponse
    {
        return $this->api('POST', '/api/v1/auth/login', [
            'email' => $user->email,
            'password' => $password,
        ]);
    }

    public function test_user_can_login_and_fetch_profile(): void
    {
        $user = User::factory()->mahasiswa()->create();

        $loginResponse = $this->login($user);

        $loginResponse->assertOk()
            ->assertJsonPath('message', 'Login berhasil.')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonPath('data.user.role', Role::Mahasiswa->value)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'access_token',
                    'token_type',
                    'expires_in',
                    'user' => ['id', 'name', 'email', 'role', 'created_at'],
                ],
            ]);

        $token = $loginResponse->json('data.access_token');

        $this->api('GET', '/api/v1/auth/me', token: $token)
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', Role::Mahasiswa->value);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $user = User::factory()->create();

        $this->login($user, 'wrong-password')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Email atau password salah.');
    }

    public function test_login_validation_errors_return_json(): void
    {
        $this->api('POST', '/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_me_requires_authentication(): void
    {
        $this->api('GET', '/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_refresh_rotates_token_and_invalidates_old_token(): void
    {
        $user = User::factory()->create();
        $oldToken = $this->login($user)->assertOk()->json('data.access_token');

        $refreshResponse = $this->api('POST', '/api/v1/auth/refresh', token: $oldToken);

        $refreshResponse->assertOk()
            ->assertJsonPath('message', 'Token berhasil diperbarui.')
            ->assertJsonStructure([
                'data' => ['access_token', 'token_type', 'expires_in'],
            ]);

        $newToken = $refreshResponse->json('data.access_token');

        $this->assertNotSame($oldToken, $newToken);

        $this->api('GET', '/api/v1/auth/me', token: $oldToken)
            ->assertStatus(401);

        $this->api('GET', '/api/v1/auth/me', token: $newToken)
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_logout_invalidates_current_token(): void
    {
        $user = User::factory()->create();
        $token = $this->login($user)->assertOk()->json('data.access_token');

        $this->api('POST', '/api/v1/auth/logout', token: $token)
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil.');

        $this->api('GET', '/api/v1/auth/me', token: $token)
            ->assertStatus(401);
    }

    public function test_role_middleware_allows_matching_role_and_forbids_other_roles(): void
    {
        Route::middleware(['auth:api', 'role:admin'])->get('/api/v1/_test/admin-only', function () {
            return response()->json(['ok' => true]);
        });

        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();

        $adminToken = $this->login($admin)->assertOk()->json('data.access_token');
        $mahasiswaToken = $this->login($mahasiswa)->assertOk()->json('data.access_token');

        $this->api('GET', '/api/v1/_test/admin-only', token: $adminToken)
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->api('GET', '/api/v1/_test/admin-only', token: $mahasiswaToken)
            ->assertStatus(403)
            ->assertJsonPath('message', 'Anda tidak memiliki akses untuk peran ini.');

        $this->api('GET', '/api/v1/_test/admin-only')
            ->assertStatus(401);
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->api('GET', '/api/v1/route-tidak-ada')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Endpoint tidak ditemukan.');
    }
}
