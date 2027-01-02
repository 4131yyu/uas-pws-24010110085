<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $email = Str::transliterate(Str::lower($request->string('email')->toString()));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        // === START R1: categories (Abiyyu) ===
        Gate::define('manage-categories', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });
        // === END R1: categories (Abiyyu) ===

        // === START R5: locations (Haekal) ===
        Gate::define('view-locations', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-locations', function (User $user): bool {
            return $user->role === Role::Admin;
        });
        // === END R5: locations (Haekal) ===
    }
    
}
