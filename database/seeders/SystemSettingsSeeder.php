<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingsSeeder extends Seeder
{
    /**
     * Hanya mengisi nilai awal; pengaturan yang sudah diubah Owner tidak ditimpa.
     */
    public function run(): void
    {
        SystemSetting::firstOrCreate(
            ['key' => 'booking.expiry_minutes'],
            ['value' => '60', 'group' => 'booking']
        );

        SystemSetting::firstOrCreate(
            ['key' => 'app.timezone'],
            ['value' => 'Asia/Jakarta', 'group' => 'general']
        );

        SystemSetting::firstOrCreate(
            ['key' => 'app.currency'],
            ['value' => 'IDR', 'group' => 'general']
        );
    }
}
