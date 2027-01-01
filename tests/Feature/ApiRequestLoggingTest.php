<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Monolog\Formatter\JsonFormatter;
use Tests\TestCase;

class ApiRequestLoggingTest extends TestCase
{
    use RefreshDatabase;

    private string $logPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logPath = storage_path('framework/testing/api-request.log');

        File::ensureDirectoryExists(dirname($this->logPath));
        File::delete($this->logPath);

        config([
            'logging.channels.api.driver' => 'single',
            'logging.channels.api.path' => $this->logPath,
            'logging.channels.api.formatter' => JsonFormatter::class,
        ]);

        Log::forgetChannel('api');
    }

    protected function tearDown(): void
    {
        File::delete($this->logPath);

        parent::tearDown();
    }

    private function api(string $method, string $uri, array $data = [], array $headers = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();

        return $this->json($method, $uri, $data, $headers);
    }

    /**
     * @return array<string, mixed>
     */
    private function latestLogEntry(): array
    {
        $this->assertFileExists($this->logPath);

        $lines = array_values(array_filter(
            file($this->logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [],
        ));

        $this->assertNotEmpty($lines);

        $entry = json_decode($lines[array_key_last($lines)], true, flags: JSON_THROW_ON_ERROR);

        return $entry;
    }

    public function test_force_json_response_sets_accept_header_and_logs_request(): void
    {
        Route::get('/api/v1/_test/accept', function (Request $request) {
            return response()->json([
                'accept' => $request->headers->get('Accept'),
            ]);
        });

        $response = $this->get('/api/v1/_test/accept', ['Accept' => 'text/html']);

        $response->assertOk()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('accept', 'application/json');

        $entry = $this->latestLogEntry();
        $requestId = $response->headers->get('X-Request-Id');

        $this->assertNotEmpty($requestId);
        $this->assertSame('api.request', $entry['message']);
        $this->assertSame($requestId, $entry['context']['request_id']);
        $this->assertSame('GET', $entry['context']['method']);
        $this->assertSame('api/v1/_test/accept', $entry['context']['path']);
        $this->assertSame(200, $entry['context']['status']);
        $this->assertNull($entry['context']['user']);
    }

    public function test_login_log_redacts_sensitive_fields_and_includes_user_info(): void
    {
        $user = User::factory()->mahasiswa()->create([
            'password' => 'super-secret-password',
        ]);

        $response = $this->api('POST', '/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'super-secret-password',
            'token' => 'rahasia-token',
            'authorization' => 'rahasia-authorization',
            'access_token' => 'rahasia-access-token',
        ], [
            'Authorization' => 'Bearer rahasia-header-token',
        ]);

        $response->assertOk();

        $entry = $this->latestLogEntry();
        $context = $entry['context'];

        $this->assertSame('api.request', $entry['message']);
        $this->assertSame($response->headers->get('X-Request-Id'), $context['request_id']);
        $this->assertSame(200, $context['status']);
        $this->assertSame($user->id, $context['user']['id']);
        $this->assertSame($user->email, $context['user']['email']);
        $this->assertSame(Role::Mahasiswa->value, $context['user']['role']);

        $this->assertSame('[REDACTED]', $context['input']['password']);
        $this->assertSame('[REDACTED]', $context['input']['token']);
        $this->assertSame('[REDACTED]', $context['input']['authorization']);
        $this->assertSame('[REDACTED]', $context['input']['access_token']);
        $this->assertSame('[REDACTED]', $context['headers']['authorization']);

        $rawLog = File::get($this->logPath);
        $this->assertStringNotContainsString('super-secret-password', $rawLog);
        $this->assertStringNotContainsString('rahasia-token', $rawLog);
        $this->assertStringNotContainsString('rahasia-authorization', $rawLog);
        $this->assertStringNotContainsString('rahasia-access-token', $rawLog);
        $this->assertStringNotContainsString('rahasia-header-token', $rawLog);
    }

    public function test_failed_api_requests_are_logged_with_status_codes(): void
    {
        $this->api('GET', '/api/v1/auth/me')
            ->assertStatus(401);

        $entry = $this->latestLogEntry();
        $this->assertSame(401, $entry['context']['status']);
        $this->assertNotEmpty($entry['context']['request_id']);
        $this->assertNull($entry['context']['user']);

        $this->api('POST', '/api/v1/auth/login', [])
            ->assertStatus(422);

        $entry = $this->latestLogEntry();
        $this->assertSame(422, $entry['context']['status']);
        $this->assertNotEmpty($entry['context']['request_id']);

        Route::middleware(['auth:api', 'role:admin'])->get('/api/v1/_test/admin-only', function () {
            return response()->json(['ok' => true]);
        });

        $user = User::factory()->mahasiswa()->create();
        $token = $this->api('POST', '/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('data.access_token');

        $this->api('GET', '/api/v1/_test/admin-only', [], [
            'Authorization' => 'Bearer '.$token,
        ])->assertStatus(403);

        $entry = $this->latestLogEntry();
        $this->assertSame(403, $entry['context']['status']);
        $this->assertSame($user->id, $entry['context']['user']['id']);

        $this->api('GET', '/api/v1/route-tidak-ada')
            ->assertStatus(404);

        $entry = $this->latestLogEntry();
        $this->assertSame(404, $entry['context']['status']);
        $this->assertNotEmpty($entry['context']['request_id']);
    }
}
