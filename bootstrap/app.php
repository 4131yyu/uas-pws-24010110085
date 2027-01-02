<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\LogApiRequest;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenBlacklistedException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenExpiredException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenInvalidException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        $middleware->prepend(ForceJsonResponse::class);
        $middleware->append(LogApiRequest::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    
        $exceptions->render(function (TokenExpiredException $e) {
            return response()->json([
                'message' => 'Token sudah kedaluwarsa.',
            ], 401);
        });
    
        $exceptions->render(function (TokenBlacklistedException $e) {
            return response()->json([
                'message' => 'Token sudah tidak berlaku. Silakan login kembali.',
            ], 401);
        });
    
        $exceptions->render(function (TokenInvalidException $e) {
            return response()->json([
                'message' => 'Token tidak valid.',
            ], 401);
        });
    
        $exceptions->render(function (JWTException $e) {
            return response()->json([
                'message' => 'Token tidak valid: '.$e->getMessage(),
            ], 401);
        });
    })->create();
