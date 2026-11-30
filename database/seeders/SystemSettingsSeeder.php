<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingsSeeder extends Seeder
{
    public function run(): void
    {
        SystemSetting::updateOrCreate(
            ['key' => 'booking.expiry_minutes'],
            ['value' => '60', 'group' => 'booking']
        );

        SystemSetting::updateOrCreate(
            ['key' => 'app.timezone'],
            ['value' => 'Asia/Jakarta', 'group' => 'general']
        );

        SystemSetting::updateOrCreate(
            ['key' => 'app.currency'],
            ['value' => 'IDR', 'group' => 'general']
        );
    }
}