<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('name', RoleName::Owner->value)->firstOrFail();

        if ($role->users()->exists()) {
            return;
        }

        $configuredPassword = config('travel.owner.password');
        $password = $configuredPassword ?: Str::password(16, symbols: false);

        User::create([
            'name' => config('travel.owner.name'),
            'email' => Str::lower(config('travel.owner.email')),
            'password' => $password,
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->command?->info('Akun Owner dibuat: '.config('travel.owner.email'));

        if (! $configuredPassword) {
            $this->command?->warn("Password Owner (catat sekarang, hanya tampil sekali): {$password}");
        }
    }
}
