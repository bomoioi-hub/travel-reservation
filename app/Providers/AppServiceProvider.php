<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Settings;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(Settings::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Nama izin di tabel permissions langsung dapat dipakai pada can:, @can, dan Gate.
        Gate::before(fn (User $user, string $ability) => $user->hasPermission($ability) ?: null);
    }
}
