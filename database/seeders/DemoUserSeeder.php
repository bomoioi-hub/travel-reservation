<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun contoh untuk pengembangan lokal, semuanya memakai password "password".
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [RoleName::FlightOperator, 'Operator Penerbangan Demo', 'penerbangan@example.com'],
            [RoleName::HotelOperator, 'Operator Hotel Demo', 'hotel@example.com'],
            [RoleName::TourOperator, 'Operator Tur Demo', 'tur@example.com'],
            [RoleName::Customer, 'Customer Demo', 'customer@example.com'],
        ];

        foreach ($accounts as [$role, $name, $email]) {
            $user = User::withTrashed()->firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => 'password',
                'role_id' => Role::where('name', $role->value)->value('id'),
                'is_active' => true,
            ]);

            if ($user->wasRecentlyCreated) {
                $user->saveProfile([]);
            }
        }
    }
}
