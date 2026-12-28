<?php

namespace App\Providers;

use App\Enums\RoleName;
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

        // Setiap operator hanya mengelola jenis produk yang sesuai perannya; Owner mengelola semuanya.
        foreach (['flights' => RoleName::FlightOperator, 'hotels' => RoleName::HotelOperator, 'tours' => RoleName::TourOperator] as $product => $role) {
            Gate::define("{$product}.manage", fn (User $user) => $user->hasPermission('products.manage_own')
                && in_array($user->roleName(), [RoleName::Owner, $role], true));
        }
    }
}
