<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class LogApiRequest
{
    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYWORDS = [
        'password',
        'token',
        'authorization',
        'access_token',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/*')) {
            return $next($request);
        }

        $requestId = (string) Str::uuid();
        $request->attributes->set('request_id', $requestId);

        $startedAt = hrtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $this->logRequest($request, $requestId, $startedAt, $this->statusFromException($exception));

            throw $exception;
        }

        $response->headers->set('X-Request-Id', $requestId);

        $this->logRequest($request, $requestId, $startedAt, $response->getStatusCode());

        return $response;
    }

    private function logRequest(Request $request, string $requestId, int $startedAt, int $status): void
    {
        $durationMs = (hrtime(true) - $startedAt) / 1_000_000;

        Log::channel('api')->info('api.request', [
            'request_id' => $requestId,
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $status,
            'duration_ms' => round($durationMs, 2),
            'ip' => $request->ip(),
            'user' => $this->userContext($request),
            'input' => $this->redact($request->all()),
            'headers' => $this->redact($request->headers->all()),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function userContext(Request $request): ?array
    {
        try {
            $user = $request->user();
        } catch (Throwable) {
            return null;
        }

        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->getAuthIdentifier(),
            'name' => $user->getAttribute('name'),
            'email' => $user->getAttribute('email'),
            'role' => $user->getAttribute('role')?->value,
        ];
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function redact(array $data): array
    {
        $redacted = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $redacted[$key] = '[REDACTED]';

                continue;
            }

            $redacted[$key] = is_array($value) ? $this->redact($value) : $value;
        }

        return $redacted;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalizedKey = Str::lower($key);

        foreach (self::SENSITIVE_KEYWORDS as $keyword) {
            if (str_contains($normalizedKey, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function statusFromException(Throwable $exception): int
    {
        return match (true) {
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            $exception instanceof AuthenticationException => 401,
            $exception instanceof AuthorizationException => 403,
            $exception instanceof ValidationException => 422,
            default => 500,
        };
    }
}
