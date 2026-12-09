<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        foreach (config('phan_quyen') as $permissions) {
            foreach ($permissions as $permission) {
                Gate::define($permission, fn (User $user) => $user->dang_hoat_dong
                    && in_array($permission, config('phan_quyen.'.$user->vai_tro, []), true));
            }
        }

        RateLimiter::for('password-email', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
