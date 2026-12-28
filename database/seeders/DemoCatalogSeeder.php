<?php

namespace Database\Seeders;

use App\Models\Flight;
use App\Models\Hotel;
use App\Models\TourPackage;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Database\Seeder;

/**
 * Produk fiktif untuk pengembangan lokal, hanya diisi saat katalog masih kosong.
 */
class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $operators = User::whereIn('email', ['penerbangan@example.com', 'hotel@example.com', 'tur@example.com'])->pluck('id', 'email');

        if ($operators->count() < 3 || Flight::exists() || Hotel::exists() || TourPackage::exists()) {
            return;
        }

        if (! app(Settings::class)->hasBankAccount()) {
            app(Settings::class)->update([
                Settings::BANK_NAME => 'Bank Contoh',
                Settings::ACCOUNT_NUMBER => '0000000000',
                Settings::ACCOUNT_HOLDER => 'Rekening Demo',
            ]);
        }

        foreach ([['Medan', 'Jakarta', 'NA 181', 1_350_000, 14], ['Jakarta', 'Medan', 'NA 182', 1_290_000, 18], ['Medan', 'Yogyakarta', 'NA 240', 1_580_000, 16]] as [$origin, $destination, $number, $price, $days]) {
            $departsAt = now('Asia/Jakarta')->addDays($days)->setTime(8, 30)->utc();
            Flight::create([
                'operator_id' => $operators['penerbangan@example.com'], 'airline' => 'Nusantara Air', 'flight_number' => $number,
                'origin' => $origin, 'destination' => $destination, 'departs_at' => $departsAt, 'arrives_at' => $departsAt->copy()->addMinutes(150),
                'price' => $price, 'seats_total' => 40, 'is_active' => true,
            ]);
        }

        $hotel = Hotel::create([
            'operator_id' => $operators['hotel@example.com'], 'name' => 'Hotel Tepi Danau', 'city' => 'Parapat',
            'address' => 'Jalan Contoh No. 1', 'description' => 'Hotel contoh dengan kamar menghadap Danau Toba.', 'is_active' => true,
        ]);
        $hotel->roomTypes()->create(['name' => 'Standar', 'capacity' => 2, 'rooms_total' => 8, 'price_per_night' => 450_000]);
        $hotel->roomTypes()->create(['name' => 'Keluarga', 'capacity' => 4, 'rooms_total' => 3, 'price_per_night' => 850_000]);

        $package = TourPackage::create([
            'operator_id' => $operators['tur@example.com'], 'name' => 'Keliling Samosir', 'destination' => 'Danau Toba', 'duration_days' => 3,
            'description' => "Hari 1: Medan ke Parapat, lalu menyeberang ke Samosir.\nHari 2: Tomok, Ambarita, dan Simanindo.\nHari 3: Kembali ke Medan.", 'is_active' => true,
        ]);

        foreach ([15, 29] as $days) {
            $package->departures()->create(['departs_on' => now()->addDays($days)->toDateString(), 'price' => 1_750_000, 'quota' => 15]);
        }
    }
}
