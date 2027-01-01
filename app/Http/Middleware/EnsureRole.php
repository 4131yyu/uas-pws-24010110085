<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return response()->json([
                'message' => 'Tidak terautentikasi.',
            ], 401);
        }

        if (! in_array($user->role?->value, $roles, true)) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses untuk peran ini.',
            ], 403);
        }

        return $next($request);
    }
}