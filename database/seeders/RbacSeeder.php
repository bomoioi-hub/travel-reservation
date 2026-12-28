<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'users.manage' => 'Kelola user dan peran',
            'operators.manage' => 'Kelola operator',
            'payments.validate' => 'Validasi pembayaran',
            'settings.manage' => 'Pengaturan sistem',
            'reports.view' => 'Lihat laporan keuangan dan audit',
            'bookings.view_own' => 'Lihat booking milik sendiri',
            'bookings.view_assigned' => 'Lihat booking yang di-assign',
        ];

        foreach ($permissions as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label]);
        }

        $matrix = [
            'owner' => ['Owner', array_keys($permissions)],
            'flight_operator' => ['Operator Penerbangan', ['bookings.view_assigned']],
            'hotel_operator' => ['Operator Hotel', ['bookings.view_assigned']],
            'tour_operator' => ['Operator Tur', ['bookings.view_assigned']],
            'customer' => ['Customer', ['bookings.view_own']],
        ];

        foreach ($matrix as $name => [$label, $permissionNames]) {
            $role = Role::updateOrCreate(['name' => $name], ['label' => $label]);
            $role->permissions()->sync(
                Permission::whereIn('name', $permissionNames)->pluck('id')
            );
        }
    }
}
